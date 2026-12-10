<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreComandaRequest extends FormRequest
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
            'Client' => ['required', 'string', 'max:255'],
            'Data_Inregistrare' => ['required', 'date'],
            'Termen_Limita' => ['required', 'date', 'after_or_equal:Data_Inregistrare'],
            'produse' => ['required', 'array', 'min:1'],
            'produse.*.ID_Produs' => ['required', 'integer', Rule::exists('produse', 'ID_Produs')],
            'produse.*.Cantitate_Comandata' => ['required', 'integer', 'min:1'],
        ];
    }
}
