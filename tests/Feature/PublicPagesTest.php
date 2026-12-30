<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Setting;
use App\Models\TimelineItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_package_page_shows_only_its_own_content(): void
    {
        [$one, $two] = Package::orderBy('slug')->get();
        $one->offices()->create(['name' => 'Kantor A', 'latitude' => -7.8, 'longitude' => 111.4]);
        $two->offices()->create(['name' => 'Kantor B', 'latitude' => -7.9, 'longitude' => 111.5]);
        $one->documents()->create(['title' => 'KAK', 'path' => 'documents/kak.pdf', 'published_at' => '2027-01-05']);

        $this->get('/paket/paket-1')->assertOk()->assertInertia(fn ($p) => $p
            ->component('Package')
            ->has('package.offices', 1)
            ->where('package.offices.0.name', 'Kantor A')
            ->where('package.offices.0.latitude', -7.8)
            ->has('package.documents', 1)
            ->where('package.documents.0.title', 'KAK')
            ->has('tabs', 2));
    }

    public function test_empty_package_renders_and_unknown_is_404(): void
    {
        $this->get('/paket/paket-2')->assertOk();
        $this->get('/paket/paket-3')->assertNotFound();
        $this->get('/paket')->assertRedirect('/paket/paket-1');
    }

    public function test_timeline_carries_status(): void
    {
        $this->travelTo('2027-03-10');
        TimelineItem::create(['title' => 'lalu', 'start_date' => '2027-03-01']);
        TimelineItem::create(['title' => 'nanti', 'start_date' => '2027-03-20', 'url' => 'https://inaproc.id']);

        $this->get('/jadwal')->assertOk()->assertInertia(fn ($p) => $p
            ->component('Timeline')
            ->where('items.0.status', 'done')
            ->where('items.1.status', 'next')
            ->where('items.1.url', 'https://inaproc.id'));
    }

    public function test_home_shows_intro_packages_and_three_coming_items(): void
    {
        $this->travelTo('2027-03-10');
        Setting::current()->update(['home_intro' => 'Halo', 'closes_at' => '2027-03-01 10:00']);
        foreach (['01', '11', '12', '13', '14'] as $day) {
            TimelineItem::create(['title' => $day, 'start_date' => "2027-03-$day"]);
        }

        $this->get('/')->assertInertia(fn ($p) => $p
            ->where('intro', 'Halo')
            ->where('open', false)
            ->has('packages', 2)
            ->has('items', 3)
            ->where('items.0.title', '11'));
    }

    public function test_home_shows_overview_and_scope_lines(): void
    {
        $this->get('/')->assertInertia(fn ($p) => $p
            ->where('overview', fn (string $text) => str_contains($text, 'mini kompetisi'))
            ->has('scope', 5));

        Setting::current()->update(['overview' => 'Baru', 'scope' => "* Satu\r\n\r\n- Dua\nTiga 24 x 7\n"]);

        $this->get('/')->assertInertia(fn ($p) => $p
            ->where('overview', 'Baru')
            ->where('scope', ['Satu', 'Dua', 'Tiga 24 x 7']));
    }

    public function test_menu_is_shown_by_default_and_can_be_hidden(): void
    {
        $this->get('/jadwal')->assertInertia(fn ($p) => $p
            ->where('menu', ['packages' => true, 'timeline' => true, 'market_sounding' => true, 'login' => true]));

        Setting::current()->update(['show_timeline' => false, 'show_login' => false, 'hero_title' => 'Judul baru']);

        $this->get('/')->assertInertia(fn ($p) => $p
            ->where('heroTitle', 'Judul baru')
            ->where('menu', ['packages' => true, 'timeline' => false, 'market_sounding' => true, 'login' => false]));
    }

    public function test_hidden_pages_cannot_be_opened(): void
    {
        Setting::current()->update(['show_packages' => false, 'show_timeline' => false, 'show_market_sounding' => false, 'show_login' => false]);
        TimelineItem::create(['title' => 'Nanti', 'start_date' => now()->addWeek(), 'url' => 'https://example.test']);

        foreach (['/paket', '/paket/paket-1', '/jadwal', '/market-sounding', '/masuk', '/masuk/abc'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->post('/market-sounding')->assertNotFound();
        $this->post('/masuk', ['email' => 'a@b.test'])->assertNotFound();

        $this->get('/')->assertOk()->assertInertia(fn ($p) => $p->has('packages', 0)->has('items', 0)->where('closesAt', ''));
    }

    public function test_hiding_one_page_leaves_the_others_open(): void
    {
        Setting::current()->update(['show_timeline' => false]);

        $this->get('/jadwal')->assertNotFound();
        $this->get('/paket/paket-1')->assertOk();
        $this->get('/masuk')->assertOk();
        $this->get('/market-sounding')->assertRedirect('/masuk');
    }

    public function test_home_notice_shows_default_text_until_edited(): void
    {
        $default = fn (string $text) => str_contains($text, 'media informasi resmi') && str_contains($text, "\n\nUntuk informasi");
        $this->get('/')->assertInertia(fn ($p) => $p->where('notice', $default));

        Setting::current()->update(['notice' => 'Catatan baru']);
        $this->get('/')->assertInertia(fn ($p) => $p->where('notice', 'Catatan baru'));

        Setting::current()->update(['notice' => null]);
        $this->get('/')->assertInertia(fn ($p) => $p->where('notice', $default));
    }

    public function test_every_page_carries_the_contact_details(): void
    {
        Setting::current()->update(['contact_address' => 'Jalan Contoh 1', 'contact_phone' => '000', 'contact_email' => 'a@b.test', 'contact_website' => 'https://example.test']);

        $this->get('/jadwal')->assertInertia(fn ($p) => $p
            ->where('contact', ['address' => 'Jalan Contoh 1', 'phone' => '000', 'email' => 'a@b.test', 'website' => 'https://example.test']));
    }

    public function test_each_package_shows_its_own_specifications_in_order(): void
    {
        $specs = [['label' => 'Jenis Layanan', 'value' => 'A'], ['label' => 'Bandwidth', 'value' => '1Gbps']];
        Package::where('slug', 'paket-2')->first()->update(['specs' => $specs]);
        Package::where('slug', 'paket-1')->first()->update(['specs' => null]);

        $this->get('/paket/paket-2')->assertInertia(fn ($p) => $p->where('package.specs', $specs));
        $this->get('/paket/paket-1')->assertInertia(fn ($p) => $p->where('package.specs', []));
    }
}
