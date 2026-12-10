<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReceptieRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(
            $this->user()?->rol?->Nume,
            ['Administrator', 'Operator_Productie'],
            true
        );
    }

    public function rules(): array
    {
        return [
            'ID_Productie' => ['required', 'integer', Rule::exists('productie', 'ID_Productie')],
            'ID_Comanda' => ['required', 'integer', Rule::exists('comenzi', 'ID_Comanda')],
            'Data_Receptie' => ['required', 'date'],
            'Cantitate' => ['required', 'integer', 'min:1'],
        ];
    }
}
