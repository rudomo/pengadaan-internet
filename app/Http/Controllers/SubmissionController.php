<?php

namespace App\Http\Controllers;

use App\Mail\SubmissionReceivedMail;
use App\Models\Package;
use App\Models\Setting;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

    public function store(Request $request)
    {
        // Checked before anything is stored: the form may have been open since before the deadline.
        abort_unless(Setting::current()->isOpen(), 403, 'Market sounding sudah ditutup.');

        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'contact_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'package_id' => ['required', 'exists:packages,id'],
            'file' => ['required', 'file', 'extensions:pdf', 'mimetypes:application/pdf', 'max:10240'],
            'declaration' => ['accepted'],
        ], [
            'file.extensions' => 'Berkas harus PDF.',
            'file.mimetypes' => 'Berkas harus PDF.',
            'file.max' => 'Berkas terlalu besar (maksimal 10 MB).',
            'file.uploaded' => 'Berkas terlalu besar (maksimal 10 MB).',
            'declaration.accepted' => 'Centang pernyataan sebelum mengirim.',
        ]);

        $submission = $request->user('participant')->submissions()->create([
            ...collect($data)->only(['company_name', 'contact_name', 'phone', 'package_id'])->all(),
            'file_path' => $request->file('file')->store('submissions', 'local'),
            'file_name' => Str::limit($request->file('file')->getClientOriginalName(), 200, '.pdf'),
        ]);

        Mail::to($request->user('participant')->email)->queue(new SubmissionReceivedMail($submission));

        return redirect()->route('submissions.create')->with('status', 'Dokumen terkirim. Cek email Anda.');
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
