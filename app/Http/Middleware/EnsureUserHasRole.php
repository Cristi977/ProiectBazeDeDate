<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        if ((int) $user->Activ !== 1) {
            return $this->logoutInactiveUser($request);
        }

        abort_unless(in_array($user->rol?->Nume, $roles, true), 403);

        return $next($request);
    }

    protected function logoutInactiveUser(Request $request): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'Email' => 'Date de autentificare invalide sau cont inactiv.',
        ]);
    }
}
