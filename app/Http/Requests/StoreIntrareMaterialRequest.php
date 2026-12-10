<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIntrareMaterialRequest extends FormRequest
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
            'ID_Material' => ['required', 'integer', Rule::exists('materiale', 'ID_Material')],
            'Data_Intrare' => ['required', 'date'],
            'Furnizor' => ['nullable', 'string', 'max:255'],
            'Document_Intrare' => ['nullable', 'string', 'max:100'],
            'Cantitate' => ['required', 'numeric', 'min:0.0001', 'max:9999999999.9999'],
            'Cost_Unitar' => ['required', 'numeric', 'min:0', 'max:9999999999.9999'],
        ];
    }
}
