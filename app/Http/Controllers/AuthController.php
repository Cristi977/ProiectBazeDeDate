<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect($this->redirectPathFor(Auth::user()));
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        return redirect($this->redirectPathFor(Auth::user()));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    protected function redirectPathFor(?object $user): string
    {
        return match ($user?->rol?->Nume) {
            'Administrator' => route('admin.dashboard'),
            'Inginer_Productie' => route('inginer.dashboard'),
            'Manager_Comenzi' => route('manager.dashboard'),
            'Operator_Productie' => route('operator.dashboard'),
            default => '/',
        };
    }
}
