<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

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
            'Cod_Produs' => ['required', 'string', 'max:50', $this->regulaCodUnic()],
            'Nume' => ['required', 'string', 'max:255'],
            'Pret_Unitate' => ['required', 'numeric', 'min:0', 'max:9999999999.9999'],
            'Activ' => ['sometimes', 'boolean'],
            ...$this->reguliRetetar(),
            ...$this->reguliPasi(),
        ];
    }

    protected function regulaCodUnic(): Unique
    {
        return Rule::unique('produse', 'Cod_Produs')->ignore($this->route('produs'));
    }

    protected function reguliRetetar(): array
    {
        return [
            'retetar' => ['required', 'array', 'min:1'],
            'retetar.*.ID_Material' => ['required', 'integer', Rule::exists('materiale', 'ID_Material')],
            'retetar.*.Cantitate_Standard' => ['required', 'numeric', 'min:0.0001', 'max:9999999999.9999'],
        ];
    }

    protected function reguliPasi(): array
    {
        return [
            'pasi' => ['required', 'array', 'min:1'],
            'pasi.*.Nume_Proces' => ['required', 'string', 'max:255'],
            'pasi.*.Timp_Standard' => ['required', 'numeric', 'min:0', 'max:9999999999.9999'],
            'pasi.*.Pret_Ora_Standard' => ['required', 'numeric', 'min:0', 'max:9999999999.9999'],
            'pasi.*.Masina' => ['nullable', 'string', 'max:100'],
        ];
    }
}
