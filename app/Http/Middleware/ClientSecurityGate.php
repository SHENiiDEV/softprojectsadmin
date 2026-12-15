<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A client login gets nothing until the password is changed and an authenticator app is bound,
 * and after that nothing until the 6-digit code of this session was entered. Staff and partners are not affected.
 */
class ClientSecurityGate
{
    private const OPEN_ROUTES = ['client.security', 'client.security.password', 'client.security.two-factor', 'client.two-factor', 'client.two-factor.verify', 'client.logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole('client') || $user->hasAnyRole(['admin', 'manager', 'curator', 'worker', 'partner'])) {
            return $next($request);
        }

        $name = (string) $request->route()?->getName();
        $needsSetup = $user->must_change_password || ! $user->hasTwoFactor();
        $passed = $request->session()->get('two_factor_user') === $user->id;

        if ($needsSetup) {
            return $this->deny($request, in_array($name, ['client.security', 'client.security.password', 'client.security.two-factor', 'client.logout'], true), 'client.security', $next);
        }

        if (! $passed) {
            return $this->deny($request, in_array($name, ['client.two-factor', 'client.two-factor.verify', 'client.logout'], true), 'client.two-factor', $next);
        }

        // Already verified: the setup pages are of no use any more.
        if (in_array($name, ['client.security', 'client.security.password', 'client.security.two-factor'], true) && $request->isMethod('get')) {
            return redirect()->route('client.dashboard');
        }

        return $next($request);
    }

    private function deny(Request $request, bool $allowed, string $route, Closure $next): Response
    {
        if ($allowed) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('livewire*')) {
            abort(403);
        }

        return redirect()->route($route);
    }
}
