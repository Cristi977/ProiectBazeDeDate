<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExecutieOperatieRequest extends FormRequest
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
            'ID_Produs' => ['required', 'integer', Rule::exists('produse', 'ID_Produs')],
            'ID_Pas' => ['required', 'integer', Rule::exists('pasi_prelucrare', 'ID_Pas')],
            'Data_Raportare' => ['required', 'date'],
            'Timp_Prelucrare' => ['required', 'numeric', 'min:0', 'max:9999999999.9999'],
            'Tarif_Orar_Aplicat' => ['required', 'numeric', 'min:0', 'max:9999999999.9999'],
            'Cantitate_Buna' => ['required', 'integer', 'min:0'],
            'Rebuturi' => ['required', 'integer', 'min:0'],
            'Observatii' => ['nullable', 'string', 'max:5000'],
            'consumuri' => ['sometimes', 'array'],
            'consumuri.*.ID_Intrare' => ['required_with:consumuri', 'integer', Rule::exists('intrari_materiale', 'ID_Intrare')],
            'consumuri.*.Cantitate_Consumata' => ['required_with:consumuri', 'numeric', 'min:0.0001', 'max:9999999999.9999'],
            'consumuri.*.Cantitate_Rebut' => ['sometimes', 'numeric', 'min:0', 'max:9999999999.9999'],
        ];
    }
}
