<?php

namespace App\Http\Controllers;

use App\Mail\MagicLinkMail;
use App\Models\LoginToken;
use App\Models\Participant;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class MagicLinkController extends Controller
{
    public function create()
    {
        return Inertia::render('Login');
    }

    public function send(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $email = $request->validate(['email' => ['required', 'email', 'max:255']])['email'];

        foreach (["login-email:$email" => 3, 'login-ip:'.$request->ip() => 10] as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages(['email' => 'Terlalu banyak permintaan. Coba lagi dalam 10 menit.']);
            }
            RateLimiter::hit($key, 600);
        }

        LoginToken::where('expires_at', '<', now()->subDay())->delete();

        $token = Str::random(64);
        LoginToken::create(['email' => $email, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addMinutes(15)]);

        // Built from APP_URL, never from the request's Host header.
        Mail::to($email)->queue(new MagicLinkMail(rtrim(config('app.url'), '/').route('login.confirm', $token, false)));

        return back()->with('status', 'Cek email Anda. Tautan berlaku 15 menit.');
    }

    // Only shows a button: mail scanners that open links must not use the token up.
    public function confirm(string $token)
    {
        return Inertia::render('Confirm', ['token' => $token, 'valid' => $this->usable($token)->exists()]);
    }

    public function consume(Request $request, string $token)
    {
        // A single conditional update, so two clicks cannot both sign in.
        if (! $this->usable($token)->update(['used_at' => now()])) {
            return redirect()->route('login')->with('status', 'Tautan sudah tidak berlaku. Minta tautan baru.');
        }

        $email = LoginToken::where('token_hash', hash('sha256', $token))->value('email');
        Auth::guard('participant')->login(Participant::firstOrCreate(['email' => $email]));
        $request->session()->regenerate();

        return redirect(Setting::current()->show_market_sounding ? '/market-sounding' : '/');
    }

    public function logout(Request $request)
    {
        Auth::guard('participant')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function usable(string $token)
    {
        return LoginToken::where('token_hash', hash('sha256', $token))->whereNull('used_at')->where('expires_at', '>', now());
    }
}
