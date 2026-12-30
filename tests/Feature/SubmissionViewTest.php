<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Participant;
use App\Models\Setting;
use App\Models\Submission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubmissionViewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
    }

    private function participant(string $email = 'v@contoh.co.id'): Participant
    {
        return Participant::firstOrCreate(['email' => $email]);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/market-sounding')->assertRedirect(route('login'));
    }

    public function test_page_reports_closed_after_deadline(): void
    {
        $this->actingAs($this->participant(), 'participant');
        $this->get('/market-sounding')->assertInertia(fn ($p) => $p->component('Submit')->where('open', true)->has('packages', 2));

        Setting::current()->update(['closes_at' => now()->subMinute()]);

        $this->get('/market-sounding')->assertInertia(fn ($p) => $p->where('open', false));
    }

    public function test_only_owner_and_admin_download(): void
    {
        Storage::disk('local')->put('submissions/x.pdf', '%PDF-1.4');
        $submission = Submission::create([
            'participant_id' => $this->participant()->id, 'package_id' => 1, 'company_name' => 'PT A',
            'contact_name' => 'B', 'phone' => '081', 'file_path' => 'submissions/x.pdf', 'file_name' => 'profil.pdf',
        ]);
        $url = "/market-sounding/{$submission->id}/file";

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs($this->participant('lain@contoh.co.id'), 'participant')->get($url)->assertForbidden();
        $this->actingAs($this->participant(), 'participant')->get($url)->assertDownload('profil.pdf');
        auth('participant')->logout();
        $this->actingAs(Admin::create(['keycloak_id' => 'k', 'name' => 'A']), 'admin')->get($url)->assertDownload('profil.pdf');
    }
}
