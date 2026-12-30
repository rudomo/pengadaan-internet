<?php

namespace Tests\Feature;

use App\Mail\MagicLinkMail;
use App\Models\LoginToken;
use App\Models\Participant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MagicLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function requestLink(string $email = 'vendor@contoh.co.id'): string
    {
        $this->post('/masuk', ['email' => $email])->assertSessionHasNoErrors();
        $url = Mail::queued(MagicLinkMail::class)->last()->url;

        return basename(parse_url($url, PHP_URL_PATH));
    }

    public function test_only_the_hash_is_stored(): void
    {
        $token = $this->requestLink();

        $this->assertSame(hash('sha256', $token), LoginToken::sole()->token_hash);
        $this->assertSame(0, Participant::count());
    }

    public function test_opening_the_link_does_not_use_it_up(): void
    {
        $token = $this->requestLink();

        $this->get("/masuk/$token")->assertOk()->assertInertia(fn ($p) => $p->component('Confirm')->where('valid', true));
        $this->get("/masuk/$token")->assertOk();
        $this->assertNull(LoginToken::sole()->used_at);
        $this->assertGuest('participant');
    }

    public function test_confirming_signs_in_once(): void
    {
        $token = $this->requestLink();

        $this->post("/masuk/$token")->assertRedirect('/market-sounding');
        $this->assertAuthenticated('participant');
        $this->assertSame('vendor@contoh.co.id', Participant::sole()->email);

        $this->post('/keluar')->assertRedirect('/');
        $this->assertGuest('participant');

        $this->post("/masuk/$token")->assertRedirect('/masuk')->assertSessionHas('status');
        $this->assertGuest('participant');
    }

    public function test_expired_link_is_refused(): void
    {
        $token = $this->requestLink();
        $this->travel(15)->minutes();

        $this->get("/masuk/$token")->assertInertia(fn ($p) => $p->where('valid', false));
        $this->post("/masuk/$token")->assertRedirect('/masuk');
        $this->assertGuest('participant');
    }

    public function test_email_case_and_spaces_give_one_account(): void
    {
        $this->post('/masuk/'.$this->requestLink(' Vendor@Contoh.co.id '));
        $this->post('/keluar');
        $this->post('/masuk/'.$this->requestLink('vendor@contoh.co.id'));

        $this->assertSame('vendor@contoh.co.id', Participant::sole()->email);
    }

    public function test_fourth_request_in_ten_minutes_is_throttled(): void
    {
        foreach (range(1, 3) as $i) {
            $this->requestLink();
        }

        $this->post('/masuk', ['email' => 'VENDOR@contoh.co.id'])->assertSessionHasErrors('email');
        Mail::assertQueuedCount(3);

        $this->travel(10)->minutes();
        $this->requestLink();
        Mail::assertQueuedCount(4);
    }

    public function test_link_ignores_a_forged_host_header(): void
    {
        config(['app.url' => 'https://pengadaan.contoh.go.id']);

        $this->post('http://jahat.example/masuk', ['email' => 'vendor@contoh.co.id']);

        $this->assertStringStartsWith('https://pengadaan.contoh.go.id/masuk/', Mail::queued(MagicLinkMail::class)->sole()->url);
    }
}
