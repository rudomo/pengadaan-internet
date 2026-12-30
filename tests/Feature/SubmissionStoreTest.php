<?php

namespace Tests\Feature;

use App\Mail\SubmissionReceivedMail;
use App\Models\Participant;
use App\Models\Setting;
use App\Models\Submission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubmissionStoreTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        Mail::fake();
        $this->actingAs(Participant::create(['email' => 'v@contoh.co.id']), 'participant');
    }

    /** A real file, so the type is detected from the content as in production. */
    private function upload(string $content = "%PDF-1.4\n%%EOF", string $name = 'a.pdf'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    private function send(array $override = [])
    {
        return $this->post('/market-sounding', array_merge([
            'company_name' => 'PT A', 'contact_name' => 'Budi', 'phone' => '0812',
            'package_id' => 1, 'file' => $this->upload(), 'declaration' => true,
        ], $override));
    }

    public function test_valid_pdf_is_stored_privately_and_confirmed(): void
    {
        $this->send()->assertSessionHasNoErrors()->assertRedirect('/market-sounding');

        $submission = Submission::sole();
        $this->assertSame('a.pdf', $submission->file_name);
        Storage::disk('local')->assertExists($submission->file_path);
        Mail::assertQueued(SubmissionReceivedMail::class, fn ($mail) => $mail->hasTo('v@contoh.co.id'));
    }

    public function test_refused_from_the_closing_second(): void
    {
        Setting::current()->update(['closes_at' => '2027-03-01 16:00:00']);
        $this->travelTo('2027-03-01 16:00:00');

        $this->send()->assertForbidden();
        $this->assertSame(0, Submission::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_bad_files_and_missing_declaration_are_rejected(): void
    {
        $this->send(['file' => $this->upload('<html><body>x</body></html>')])->assertSessionHasErrors('file');
        $this->send(['file' => $this->upload(name: 'a.exe')])->assertSessionHasErrors('file');
        $this->send(['file' => $this->upload("%PDF-1.4\n".str_repeat('0', 10240 * 1024))])->assertSessionHasErrors('file');
        $this->send(['declaration' => false])->assertSessionHasErrors('declaration');
        $this->send(['package_id' => 99])->assertSessionHasErrors('package_id');

        $this->assertSame(0, Submission::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_second_send_for_the_same_package_is_accepted(): void
    {
        $this->send();
        $this->send()->assertSessionHasNoErrors();

        $this->assertSame(2, Submission::count());
    }
}
