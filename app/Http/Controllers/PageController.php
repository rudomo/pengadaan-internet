<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\PackageDocument;
use App\Models\Setting;
use App\Models\TimelineItem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PageController extends Controller
{
    public function home()
    {
        $setting = Setting::current();

        return Inertia::render('Home', [
            'heroTitle' => $setting->hero_title,
            'intro' => $setting->home_intro,
            'overview' => $setting->overview,
            'notice' => $setting->notice ?: Setting::DEFAULT_NOTICE,
            // One item per line; a pasted bullet mark is dropped.
            'scope' => Str::of($setting->scope)->explode("\n")
                ->map(fn (string $line) => trim(preg_replace('/^\s*[*•-]\s+/u', '', $line)))
                ->filter()->values(),
            'open' => $setting->isOpen(),
            'closesAt' => $setting->show_market_sounding && $setting->closes_at
                ? $setting->closes_at->translatedFormat('j F Y, H:i').' WIB'
                : '',
            'packages' => $setting->show_packages
                ? Package::withCount('offices')->orderBy('slug')->get(['id', 'slug', 'name'])
                : [],
            'items' => $setting->show_timeline
                ? TimelineItem::withStatuses()->where('status', '!=', 'done')->take(3)->values()
                : [],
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
                'specs' => $package->specs ?? [],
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
