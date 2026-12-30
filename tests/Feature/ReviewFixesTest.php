<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Package;
use App\Models\Participant;
use App\Models\Setting;
use App\Models\Submission;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Config;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use League\Flysystem\UnableToWriteFile;
use Tests\TestCase;

class ReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** Goes through the real Livewire endpoint, which Livewire::test() skips. */
    public function test_admin_actions_are_refused_after_sign_out(): void
    {
        $this->actingAs(Admin::create(['keycloak_id' => 'k', 'name' => 'A']), 'admin');
        $html = $this->get('/admin/manage-settings')->assertOk()->getContent();
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);
        $snapshot = collect($matches[1])->map(fn (string $s) => html_entity_decode($s, ENT_QUOTES))
            ->first(fn (string $s) => str_contains(json_decode($s, true)['memo']['name'], 'ManageSettings'));
        $this->assertNotNull($snapshot);

        auth('admin')->logout();
        $this->flushSession();

        $this->postJson(app('livewire')->getUpdateUri(), ['components' => [[
            'snapshot' => $snapshot,
            'updates' => ['data.home_intro' => 'diubah tamu'],
            'calls' => [['path' => '', 'method' => 'save', 'params' => []]],
        ]]], ['X-Livewire' => 'true'])->assertUnauthorized();

        $this->assertNull(Setting::current()->home_intro);
    }

    public function test_a_failed_disk_write_is_not_reported_as_sent(): void
    {
        Mail::fake();
        // The configured disk, with an adapter that fails the way a full disk does.
        $root = sys_get_temp_dir().'/disk-'.uniqid();
        $adapter = new class($root) extends LocalFilesystemAdapter
        {
            public function writeStream(string $path, $contents, Config $config): void
            {
                throw UnableToWriteFile::atLocation($path, 'No space left on device');
            }
        };
        Storage::set('local', new FilesystemAdapter(new Filesystem($adapter), $adapter, config('filesystems.disks.local')));
        $pdf = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($pdf, "%PDF-1.4\n%%EOF");

        $this->actingAs(Participant::create(['email' => 'v@contoh.co.id']), 'participant')
            ->post('/market-sounding', [
                'company_name' => 'PT A', 'contact_name' => 'B', 'phone' => '0', 'package_id' => 1,
                'file' => new UploadedFile($pdf, 'a.pdf', null, null, true), 'declaration' => true,
            ])->assertServerError();

        $this->assertSame(0, Submission::count());
        Mail::assertNothingQueued();
    }

    public function test_removing_or_replacing_a_document_removes_its_public_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('documents/lama.pdf', 'a');
        Storage::disk('public')->put('documents/baru.pdf', 'b');
        $document = Package::first()->documents()->create(['title' => 'KAK', 'path' => 'documents/lama.pdf', 'published_at' => today()]);

        $document->update(['path' => 'documents/baru.pdf']);
        Storage::disk('public')->assertMissing('documents/lama.pdf');
        Storage::disk('public')->assertExists('documents/baru.pdf');

        $document->delete();
        Storage::disk('public')->assertMissing('documents/baru.pdf');
    }

    public function test_validation_messages_are_indonesian(): void
    {
        $this->post('/masuk', ['email' => 'bukan-email'])
            ->assertSessionHasErrors(['email' => 'Email harus berupa alamat email yang valid.']);
    }
}
