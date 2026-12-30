<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePageIsShown
{
    /**
     * A page switched off under "Halaman" does not exist for visitors.
     */
    public function handle(Request $request, Closure $next, string $page): Response
    {
        abort_unless(Setting::current()->{"show_{$page}"}, 404);

        return $next($request);
    }
}
