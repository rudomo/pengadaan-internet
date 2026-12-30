<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable implements FilamentUser
{
    protected $guarded = ['id'];

    // Only the Keycloak role check creates rows in this table.
    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }
}
