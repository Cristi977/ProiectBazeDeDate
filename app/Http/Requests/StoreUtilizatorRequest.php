<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUtilizatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol?->Nume === 'Administrator';
    }

    public function rules(): array
    {
        return [
            'ID_Rol' => ['required', 'integer', Rule::exists('roluri', 'ID_Rol')],
            'Nume' => ['required', 'string', 'max:150'],
            'Email' => ['required', 'string', 'email', 'max:191', Rule::unique('utilizatori', 'Email')],
            'Parola' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'Activ' => ['sometimes', 'boolean'],
        ];
    }
}
