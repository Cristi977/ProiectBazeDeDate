<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaterialRequest extends FormRequest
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
            'Cod_Material' => ['required', 'string', 'max:50', Rule::unique('materiale', 'Cod_Material')],
            'Nume' => ['required', 'string', 'max:255'],
            'Unitate_Masura' => ['required', 'string', 'max:20'],
            'Prag_Minim' => ['required', 'numeric', 'min:0', 'max:9999999999.9999'],
            'Activ' => ['sometimes', 'boolean'],
        ];
    }
}
