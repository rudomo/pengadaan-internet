<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'participant' => fn () => $request->user('participant')?->only('email'),
            'status' => fn () => $request->session()->get('status'),
            'contact' => function (): array {
                $setting = Setting::current();

                return [
                    'address' => $setting->contact_address,
                    'phone' => $setting->contact_phone,
                    'email' => $setting->contact_email,
                    'website' => $setting->contact_website,
                ];
            },
            'menu' => function (): array {
                $setting = Setting::current();

                return [
                    'packages' => $setting->show_packages,
                    'timeline' => $setting->show_timeline,
                    'market_sounding' => $setting->show_market_sounding,
                    'login' => $setting->show_login,
                ];
            },
        ];
    }
}
