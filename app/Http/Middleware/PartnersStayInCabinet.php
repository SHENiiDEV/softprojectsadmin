<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Partners only get the limited cabinet: they may use partner.* routes, their profile,
 * logout / password / verification flows and Livewire's internal endpoints.
 * Everything else is redirected to the cabinet.
 */
class PartnersStayInCabinet
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole('partner') || $user->hasAnyRole(['admin', 'manager', 'curator', 'worker'])) {
            return $next($request);
        }

        $name = (string) $request->route()?->getName();

        $allowed = str_starts_with($name, 'partner.')
            || in_array($name, ['profile', 'logout', 'verification.notice', 'verification.verify', 'verification.send', 'password.confirm', 'password.update'], true)
            || $request->is('livewire*', 'livewire-*', 'up', 'sw.js', 'manifest*', 'logout')
            || str_starts_with((string) $request->path(), 'livewire');

        if ($allowed) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403);
        }

        return redirect()->route('partner.dashboard');
    }
}
