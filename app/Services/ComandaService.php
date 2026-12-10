<?php

namespace App\Services;

use App\Exceptions\OperatiuneInvalidaException;
use App\Models\AlertaMaterial;
use App\Models\Comanda;
use App\Models\Material;
use App\Models\PasPrelucrare;
use App\Models\Productie;
use App\Models\Produs;
use Illuminate\Support\Facades\DB;

class ComandaService
{
    public function __construct(private AlertaMaterialService $alertaService) {}

    public function creeazaComanda(array $dateComanda, array $liniiProduse, int $managerId): Comanda
    {
        $linii = $this->normalizeazaLinii($liniiProduse);
        $this->valideazaLinii($linii);

        return DB::transaction(function () use ($dateComanda, $linii, $managerId): Comanda {
            $comanda = Comanda::create([
                'ID_Manager' => $managerId,
                'Client' => $dateComanda['Client'],
                'Data_Inregistrare' => $dateComanda['Data_Inregistrare'] ?? today()->toDateString(),
                'Termen_Limita' => $dateComanda['Termen_Limita'],
                'Stare' => 'Asteptare',
            ]);
            $this->adaugaLinii($comanda, $linii);
            return $comanda->fresh(['produse']);
        });
    }

    public function lanseazaInProductie(Comanda $comanda): array
    {
        return DB::transaction(fn (): array => $this->executaLansarea($comanda));
    }

    protected function executaLansarea(Comanda $comanda): array
    {
        $this->valideazaLansare($comanda);
        $linii = $comanda->produse()->get();
        $necesar = $this->calculeazaNecesar($linii);
        $deficite = $this->calculeazaDeficite($necesar);
        if ($deficite !== []) {
            $this->creeazaAlerte($deficite, $comanda);
            return ['succes' => false, 'deficite' => $deficite];
        }

        $loturi = $this->creeazaLoturi($comanda, $linii);
        $comanda->Stare = 'Productie';
        $comanda->save();
        return ['succes' => true, 'loturi' => $loturi];
    }

    public function anuleazaComanda(Comanda $comanda): Comanda
    {
        if ($comanda->Stare !== 'Asteptare') {
            throw OperatiuneInvalidaException::pentru(
                'Doar comenzile aflate in asteptare pot fi anulate.'
            );
        }
        $comanda->Stare = 'Anulata';
        $comanda->save();

        return $comanda;
    }

    public function rezolvaAlerta(AlertaMaterial $alerta, int $userId): AlertaMaterial
    {
        if ($alerta->Stare !== 'Activa') {
            throw OperatiuneInvalidaException::pentru('Alerta nu mai este activa.');
        }

        $alerta->Stare = 'Rezolvata';
        $alerta->Data_Rezolvare = now();
        $alerta->ID_Utilizator_Rezolvare = $userId;
        $alerta->save();

        return $alerta;
    }

    protected function normalizeazaLinii(array $linii): array
    {
        $normalizate = [];

        foreach ($linii as $linie) {
            $idProdus = (int) ($linie['ID_Produs'] ?? 0);
            $cantitate = (int) ($linie['Cantitate_Comandata'] ?? 0);

            if ($idProdus <= 0 || $cantitate <= 0) {
                throw OperatiuneInvalidaException::pentru(
                    'Liniile comenzii trebuie sa contina produs si cantitate pozitiva.'
                );
            }

            $normalizate[$idProdus] = ($normalizate[$idProdus] ?? 0) + $cantitate;
        }

        return $normalizate;
    }

    protected function valideazaLinii(array $linii): void
    {
        if ($linii === []) {
            throw OperatiuneInvalidaException::pentru('Comanda trebuie sa contina cel putin un produs.');
        }
    }

    protected function adaugaLinii(Comanda $comanda, array $linii): void
    {
        $rows = [];
        foreach ($linii as $idProdus => $cantitate) {
            $produs = Produs::findOrFail($idProdus);
            $rows[] = [
                'ID_Comanda' => $comanda->ID_Comanda,
                'ID_Produs' => $produs->ID_Produs,
                'Cantitate_Comandata' => $cantitate,
                'Pret_Unitate' => $produs->Pret_Unitate,
            ];
        }

        DB::table('detalii_comanda')->insert($rows);
    }

    protected function valideazaLansare(Comanda $comanda): void
    {
        if ($comanda->Stare !== 'Asteptare') {
            throw OperatiuneInvalidaException::pentru(
                'Doar comenzile aflate in asteptare pot fi lansate in productie.'
            );
        }

        $linii = $comanda->produse()->get();

        if ($linii->isEmpty()) {
            throw OperatiuneInvalidaException::pentru('Comanda nu are linii de produs.');
        }

        foreach ($linii as $produs) {
            $this->valideazaRetetarProdus($produs);
        }
    }

    protected function valideazaRetetarProdus(Produs $produs): void
    {
        $areRetetar = DB::table('retetar')->where('ID_Produs', $produs->ID_Produs)->exists();
        $arePasi = PasPrelucrare::where('ID_Produs', $produs->ID_Produs)->exists();

        if (! $areRetetar || ! $arePasi) {
            throw OperatiuneInvalidaException::pentru(
                'Produsul ' . $produs->Nume . ' nu are retetar sau pasi de prelucrare.'
            );
        }
    }

    protected function calculeazaNecesar(iterable $linii): array
    {
        $necesar = [];
        foreach ($linii as $produs) {
            $cantitate = (int) $produs->pivot->Cantitate_Comandata;
            $retetar = DB::table('retetar')->where('ID_Produs', $produs->ID_Produs)->get();
            foreach ($retetar as $componenta) {
                $idMaterial = (int) $componenta->ID_Material;
                $necesar[$idMaterial] = ($necesar[$idMaterial] ?? 0)
                    + $cantitate * (float) $componenta->Cantitate_Standard;
            }
        }

        return $necesar;
    }

    protected function calculeazaDeficite(array $necesar): array
    {
        $deficite = [];
        foreach ($necesar as $idMaterial => $cantitateNecesara) {
            $material = Material::find($idMaterial);

            if (! $material) {
                continue;
            }

            $deficit = $this->deficitPentru($material, $cantitateNecesara);

            if ($deficit !== null) {
                $deficite[] = $deficit;
            }
        }

        return $deficite;
    }

    protected function deficitPentru(Material $material, float $cantitateNecesara): ?array
    {
        $disponibil = $material->stocDisponibil();

        if ($disponibil >= $cantitateNecesara) {
            return null;
        }

        return [
            'ID_Material' => $material->ID_Material,
            'Nume' => $material->Nume,
            'Unitate_Masura' => $material->Unitate_Masura,
            'Cantitate_Necesara' => $cantitateNecesara,
            'Cantitate_Disponibila' => max(0, $disponibil),
        ];
    }

    protected function creeazaAlerte(array $deficite, Comanda $comanda): void
    {
        foreach ($deficite as $deficit) {
            $this->alertaService->creeazaPentruDeficit($comanda, $deficit);
        }
    }

    protected function creeazaLoturi(Comanda $comanda, iterable $linii): array
    {
        $loturi = [];

        foreach ($linii as $produs) {
            $loturi[] = Productie::create([
                'ID_Comanda' => $comanda->ID_Comanda,
                'ID_Produs' => $produs->ID_Produs,
                'ID_Pas_Curent' => $this->primulPas($produs),
                'Cantitate_Planificata' => (int) $produs->pivot->Cantitate_Comandata,
                'Stare' => 'In_lucru',
                'Data_Inceput' => now(),
            ]);
        }

        return $loturi;
    }

    protected function primulPas(Produs $produs): int
    {
        $pas = PasPrelucrare::where('ID_Produs', $produs->ID_Produs)
            ->orderBy('Ordine_Executie')
            ->first();

        if (! $pas) {
            throw OperatiuneInvalidaException::pentru('Produsul nu are pasi de prelucrare.');
        }

        return (int) $pas->ID_Pas;
    }
}
