<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUtilizatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol?->Nume === 'Administrator';
    }

    public function rules(): array
    {
        $utilizatorId = $this->route('utilizator') ?? $this->route('id');

        return [
            'ID_Rol' => ['sometimes', 'integer', Rule::exists('roluri', 'ID_Rol')],
            'Nume' => ['sometimes', 'string', 'max:150'],
            'Email' => [
                'sometimes', 'string', 'email', 'max:191',
                Rule::unique('utilizatori', 'Email')->ignore($utilizatorId, 'ID_Utilizator'),
            ],
            'Parola' => ['nullable', 'string', 'min:8', 'max:255', 'confirmed'],
            'Activ' => ['sometimes', 'boolean'],
        ];
    }
}
