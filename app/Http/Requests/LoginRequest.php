<?php

namespace App\Http\Requests;

use App\Models\Utilizator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'Email' => ['required', 'string', 'email', 'max:191'],
            'password' => ['required', 'string'],
        ];
    }

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();
        $email = Str::lower((string) $this->input('Email'));
        $user = Utilizator::where('Email', $email)->first();

        if (! $user || ! $user->Activ || ! Hash::check((string) $this->input('password'), $user->Parola_Hash)) {
            RateLimiter::hit($this->throttleKey(), 60);
            throw ValidationException::withMessages([
                'Email' => 'Date de autentificare invalide sau cont inactiv.',
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        Auth::login($user);
    }

    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }
        $seconds = RateLimiter::availableIn($this->throttleKey());
        throw ValidationException::withMessages([
            'Email' => "Prea multe incercari. Reincercati in {$seconds} secunde.",
        ]);
    }

    protected function throttleKey(): string
    {
        return Str::lower((string) $this->input('Email')).'|'.$this->ip();
    }
}
