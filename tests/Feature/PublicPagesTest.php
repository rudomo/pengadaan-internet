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
}
