<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Setting;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class SubmissionController extends Controller
{
    public function create(Request $request)
    {
        $setting = Setting::current();

        return Inertia::render('Submit', [
            'open' => $setting->isOpen(),
            'closesAt' => $setting->closes_at ? $setting->closes_at->translatedFormat('j F Y, H:i').' WIB' : null,
            'packages' => Package::orderBy('slug')->get(['id', 'name']),
            'mine' => $request->user('participant')->submissions()->with('package')->latest('id')->get()
                ->map(fn (Submission $s) => [
                    'id' => $s->id,
                    'package' => $s->package->name,
                    'file_name' => $s->file_name,
                    'sent_at' => $s->created_at->translatedFormat('j F Y, H:i').' WIB',
                ]),
        ]);
    }

    public function file(Submission $submission)
    {
        abort_unless(
            Auth::guard('admin')->check() || Auth::guard('participant')->id() === $submission->participant_id,
            403,
        );

        return Storage::disk('local')->download($submission->file_path, $submission->file_name);
    }
}
