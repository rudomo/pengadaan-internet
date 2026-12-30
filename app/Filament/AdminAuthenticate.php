<?php

namespace App\Filament;

use Filament\Http\Middleware\Authenticate;

class AdminAuthenticate extends Authenticate
{
    protected function redirectTo($request): ?string
    {
        return route('admin.sso');
    }
}
