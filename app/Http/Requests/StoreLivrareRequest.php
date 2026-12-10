<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'ID_Comanda' => ['required', 'integer', Rule::exists('comenzi', 'ID_Comanda')],
            'ID_Produs' => ['required', 'integer', Rule::exists('produse', 'ID_Produs')],
            'Data_Iesire' => ['required', 'date'],
            'Cantitate' => ['required', 'integer', 'min:1'],
            'Document_Iesire' => ['nullable', 'string', 'max:100'],
        ];
    }
}
