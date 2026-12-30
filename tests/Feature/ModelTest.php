<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Setting;
use App\Models\TimelineItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_two_packages(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(['paket-1', 'paket-2'], Package::orderBy('slug')->pluck('slug')->all());
        $this->assertSame(1, Setting::count());
    }

    public function test_open_until_closing_second(): void
    {
        $this->assertTrue(Setting::current()->isOpen());

        Setting::current()->update(['closes_at' => '2027-03-01 16:00:00']);

        $this->travelTo('2027-03-01 15:59:59');
        $this->assertTrue(Setting::current()->isOpen());
        $this->travelTo('2027-03-01 16:00:00');
        $this->assertFalse(Setting::current()->isOpen());
    }

    public function test_timeline_statuses(): void
    {
        $this->travelTo('2027-03-10 12:00:00');
        TimelineItem::create(['title' => 'depan', 'start_date' => '2027-03-17']);
        TimelineItem::create(['title' => 'kemarin', 'start_date' => '2027-03-09']);
        TimelineItem::create(['title' => 'berjalan', 'start_date' => '2027-03-08', 'end_date' => '2027-03-10']);

        $items = TimelineItem::withStatuses();

        $this->assertSame(['berjalan', 'kemarin', 'depan'], $items->pluck('title')->all());
        $this->assertSame(['next', 'done', 'later'], $items->pluck('status')->all());
    }
}
