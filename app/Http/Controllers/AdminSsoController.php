<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class AdminSsoController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('keycloak')->redirect();
    }

    public function callback(Request $request)
    {
        try {
            $user = Socialite::driver('keycloak')->user();
        } catch (InvalidStateException) {
            return redirect()->route('admin.sso');
        }

        abort_unless($this->hasAdminRole($user->token), 403, 'Akun Anda tidak memiliki akses admin.');

        $admin = Admin::updateOrCreate(
            ['keycloak_id' => $user->getId()],
            ['name' => $user->getName() ?? $user->getNickname() ?? 'Admin', 'email' => $user->getEmail()],
        );

        Auth::guard('admin')->login($admin);
        $request->session()->regenerate();

        return redirect('/admin');
    }

    // The token comes straight from Keycloak's token endpoint over TLS, so its payload is trusted as is.
    private function hasAdminRole(string $token): bool
    {
        $payload = json_decode(base64_decode(strtr(explode('.', $token)[1] ?? '', '-_', '+/')), true) ?? [];
        $client = config('services.keycloak.role_client');
        $roles = $client
            ? ($payload['resource_access'][$client]['roles'] ?? [])
            : ($payload['realm_access']['roles'] ?? []);

        return in_array(config('services.keycloak.admin_role'), $roles, true);
    }
}
