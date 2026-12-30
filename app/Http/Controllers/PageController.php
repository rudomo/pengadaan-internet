<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\PackageDocument;
use App\Models\Setting;
use App\Models\TimelineItem;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class PageController extends Controller
{
    public function home()
    {
        $setting = Setting::current();

        return Inertia::render('Home', [
            'intro' => $setting->home_intro,
            'open' => $setting->isOpen(),
            'closesAt' => $setting->closes_at?->translatedFormat('j F Y, H:i').($setting->closes_at ? ' WIB' : ''),
            'packages' => Package::withCount('offices')->orderBy('slug')->get(['id', 'slug', 'name']),
            'items' => TimelineItem::withStatuses()->where('status', '!=', 'done')->take(3)->values(),
        ]);
    }

    public function package(Package $package)
    {
        return Inertia::render('Package', [
            'tabs' => Package::orderBy('slug')->get(['slug', 'name']),
            'package' => [
                'slug' => $package->slug,
                'name' => $package->name,
                'description' => $package->description,
                'offices' => $package->offices()->get(['name', 'address', 'latitude', 'longitude']),
                'documents' => $package->documents->map(fn (PackageDocument $d) => [
                    'title' => $d->title,
                    'url' => Storage::disk('public')->url($d->path),
                    'size' => $d->size,
                    'published_at' => $d->published_at->format('Y-m-d'),
                ]),
            ],
        ]);
    }

    public function timeline()
    {
        return Inertia::render('Timeline', ['items' => TimelineItem::withStatuses()]);
    }
}
