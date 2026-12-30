<?php

namespace App\Http\Responses;

use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Laravel\Socialite\Facades\Socialite;

class KeycloakLogoutResponse implements LogoutResponse
{
    public function toResponse($request)
    {
        return redirect()->away(
            Socialite::driver('keycloak')->getLogoutUrl(url('/'), config('services.keycloak.client_id'))
        );
    }
}
