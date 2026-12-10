<?php

namespace App\Services;

use App\Exceptions\OperatiuneInvalidaException;
use App\Models\ExecutieOperatie;
use App\Models\IntrareMaterial;
use App\Models\Material;
use App\Models\PasPrelucrare;
use App\Models\Productie;
use App\Models\Produs;
use App\Models\Stoc;
use Illuminate\Support\Facades\DB;

class CatalogTehnologicService
{
    public function salveazaProdusComplet(
        array $dateProdus,
        array $retetarItems,
        array $pasiItems,
        int $inginerId
    ): Produs {
        $this->valideazaCatalog($retetarItems, $pasiItems);

        return DB::transaction(function () use ($dateProdus, $retetarItems, $pasiItems, $inginerId): Produs {
            $produs = $this->salveazaProdus($dateProdus, $inginerId);
            $this->sincronizeazaRetetar($produs, $retetarItems);
            $this->sincronizeazaPasi($produs, $pasiItems);
            $this->creeazaStocInitial($produs);

            return $produs->fresh(['materiale', 'pasiPrelucrare', 'stoc']);
        });
    }

    public function inregistreazaMaterial(array $date): Material
    {
        $campuri = [
            'Cod_Material' => $date['Cod_Material'],
            'Nume' => $date['Nume'],
            'Unitate_Masura' => $date['Unitate_Masura'],
            'Prag_Minim' => $date['Prag_Minim'] ?? 0,
            'Activ' => $date['Activ'] ?? 1,
        ];

        if (empty($date['ID_Material'])) {
            return Material::create($campuri);
        }

        $material = Material::findOrFail($date['ID_Material']);
        $material->fill($campuri);
        $material->save();

        return $material;
    }

    public function inregistreazaIntrareMaterial(array $date, int $userId): IntrareMaterial
    {
        return IntrareMaterial::create([
            'ID_Material' => $date['ID_Material'],
            'ID_Utilizator' => $userId,
            'Data_Intrare' => $date['Data_Intrare'],
            'Furnizor' => $date['Furnizor'] ?? null,
            'Document_Intrare' => $date['Document_Intrare'] ?? null,
            'Cantitate' => $date['Cantitate'],
            'Cost_Unitar' => $date['Cost_Unitar'],
        ]);
    }

    protected function valideazaCatalog(array $retetarItems, array $pasiItems): void
    {
        $this->valideazaRetetar($retetarItems);
        $this->valideazaPasi($pasiItems);
    }

    protected function valideazaRetetar(array $items): void
    {
        if ($items === []) {
            throw OperatiuneInvalidaException::pentru('Retetarul produsului nu poate fi gol.');
        }

        foreach ($items as $item) {
            if ((float) ($item['Cantitate_Standard'] ?? 0) <= 0) {
                throw OperatiuneInvalidaException::pentru('Cantitatile din retetar trebuie sa fie pozitive.');
            }
        }
    }

    protected function valideazaPasi(array $items): void
    {
        if ($items === []) {
            throw OperatiuneInvalidaException::pentru('Produsul trebuie sa aiba cel putin un pas de prelucrare.');
        }

        foreach ($items as $item) {
            if (trim((string) ($item['Nume_Proces'] ?? '')) === '') {
                throw OperatiuneInvalidaException::pentru('Fiecare pas trebuie sa aiba un nume.');
            }
        }
    }

    protected function salveazaProdus(array $date, int $inginerId): Produs
    {
        $campuri = [
            'Cod_Produs' => $date['Cod_Produs'],
            'Nume' => $date['Nume'],
            'Pret_Unitate' => $date['Pret_Unitate'],
            'ID_Inginer' => $inginerId,
            'Activ' => $date['Activ'] ?? 1,
        ];

        if (empty($date['ID_Produs'])) {
            return Produs::create($campuri);
        }

        $produs = Produs::findOrFail($date['ID_Produs']);
        $produs->fill($campuri);
        $produs->save();

        return $produs;
    }

    protected function sincronizeazaRetetar(Produs $produs, array $items): void
    {
        DB::table('retetar')->where('ID_Produs', $produs->ID_Produs)->delete();
        DB::table('retetar')->insert($this->randuriRetetar($produs, $items));
    }

    protected function randuriRetetar(Produs $produs, array $items): array
    {
        $rows = [];

        foreach ($this->agregaCantitati($items) as $idMaterial => $cantitate) {
            $rows[] = [
                'ID_Produs' => $produs->ID_Produs,
                'ID_Material' => $idMaterial,
                'Cantitate_Standard' => $cantitate,
            ];
        }

        return $rows;
    }

    protected function agregaCantitati(array $items): array
    {
        $cantitati = [];

        foreach ($items as $item) {
            $idMaterial = (int) $item['ID_Material'];
            $cantitati[$idMaterial] = ($cantitati[$idMaterial] ?? 0)
                + (float) $item['Cantitate_Standard'];
        }

        return $cantitati;
    }

    protected function sincronizeazaPasi(Produs $produs, array $items): void
    {
        $this->protejeazaIstoricul($produs, $items);
        DB::table('pasi_prelucrare')->where('ID_Produs', $produs->ID_Produs)->delete();

        foreach (array_values($items) as $index => $item) {
            PasPrelucrare::create([
                'ID_Produs' => $produs->ID_Produs,
                'Ordine_Executie' => $index + 1,
                'Nume_Proces' => $item['Nume_Proces'],
                'Timp_Standard' => $item['Timp_Standard'],
                'Pret_Ora_Standard' => $item['Pret_Ora_Standard'],
                'Masina' => $item['Masina'] ?? null,
            ]);
        }
    }

    protected function protejeazaIstoricul(Produs $produs, array $items): void
    {
        if ($this->pasiModificati($produs, $items) && $this->areIstoricProductie($produs->ID_Produs)) {
            throw OperatiuneInvalidaException::pentru(
                'Pasi de prelucrare nu pot fi modificati dupa pornirea productiei.'
            );
        }
    }

    protected function pasiModificati(Produs $produs, array $items): bool
    {
        $existenti = PasPrelucrare::where('ID_Produs', $produs->ID_Produs)
            ->orderBy('Ordine_Executie')
            ->get();

        if ($existenti->count() !== count($items)) {
            return true;
        }

        foreach ($existenti->values() as $index => $pas) {
            if ($this->pasDiferit($pas, $items[$index], $index + 1)) {
                return true;
            }
        }

        return false;
    }

    protected function pasDiferit(PasPrelucrare $pas, array $item, int $ordine): bool
    {
        return (int) $pas->Ordine_Executie !== $ordine
            || $pas->Nume_Proces !== $item['Nume_Proces']
            || (float) $pas->Timp_Standard !== (float) $item['Timp_Standard']
            || (float) $pas->Pret_Ora_Standard !== (float) $item['Pret_Ora_Standard']
            || (string) $pas->Masina !== (string) ($item['Masina'] ?? '');
    }

    protected function areIstoricProductie(int $idProdus): bool
    {
        return Productie::where('ID_Produs', $idProdus)->exists()
            || ExecutieOperatie::where('ID_Produs', $idProdus)->exists();
    }

    protected function creeazaStocInitial(Produs $produs): void
    {
        Stoc::firstOrCreate(
            ['ID_Produs' => $produs->ID_Produs],
            ['Cantitate' => 0]
        );
    }
}
