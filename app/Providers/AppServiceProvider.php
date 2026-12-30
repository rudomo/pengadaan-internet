<?php

namespace App\Providers;

use App\Http\Responses\KeycloakLogoutResponse;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use SocialiteProviders\Keycloak\KeycloakExtendSocialite;
use SocialiteProviders\Manager\SocialiteWasCalled;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(LogoutResponse::class, KeycloakLogoutResponse::class);
    }

    public function boot(): void
    {
        Event::listen(SocialiteWasCalled::class, KeycloakExtendSocialite::class.'@handle');
    }
}
