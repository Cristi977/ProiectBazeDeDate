<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProdusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(
            $this->user()?->rol?->Nume,
            ['Administrator', 'Inginer_Productie'],
            true
        );
    }

    public function rules(): array
    {
        return [
            'ID_Inginer' => ['required', 'integer', Rule::exists('utilizatori', 'ID_Utilizator')],
            'Cod_Produs' => ['required', 'string', 'max:50', Rule::unique('produse', 'Cod_Produs')],
            'Nume' => ['required', 'string', 'max:255'],
            'Pret_Unitate' => ['required', 'numeric', 'min:0', 'max:9999999999.9999'],
            'Activ' => ['sometimes', 'boolean'],
        ];
    }
}
