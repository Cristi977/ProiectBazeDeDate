<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreLivrareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(
            $this->user()?->rol?->Nume,
            ['Administrator', 'Manager_Comenzi'],
            true
        );
    }

    public function rules(): array
    {
        return [
            'Document_Iesire' => ['nullable', 'string', 'max:100'],
        ];
    }
}
