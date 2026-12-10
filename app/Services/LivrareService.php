<?php

namespace App\Services;

use App\Exceptions\OperatiuneInvalidaException;
use App\Exceptions\StocInsuficientException;
use App\Models\Comanda;
use App\Models\GestionareIesire;
use App\Models\Produs;
use App\Models\Stoc;
use Illuminate\Support\Facades\DB;

class LivrareService
{
    public function livreazaComanda(
        Comanda $comanda,
        int $managerId,
        ?string $documentIesire = null
    ): void {
        DB::transaction(function () use ($comanda, $managerId, $documentIesire): void {
            $this->valideazaStare($comanda);

            foreach ($comanda->produse()->get() as $produs) {
                $this->livreazaLinie($comanda, $produs, $managerId, $documentIesire);
            }

            $comanda->Stare = 'Livrata';
            $comanda->save();
        });
    }

    protected function valideazaStare(Comanda $comanda): void
    {
        if ($comanda->Stare !== 'Finalizata') {
            throw OperatiuneInvalidaException::pentru(
                'Doar comenzile finalizate pot fi livrate.'
            );
        }
    }

    protected function livreazaLinie(
        Comanda $comanda,
        Produs $produs,
        int $managerId,
        ?string $documentIesire
    ): void {
        $cantitate = $this->cantitateRamasa($comanda, $produs);

        if ($cantitate <= 0) {
            return;
        }

        $stoc = $this->stocBlocat((int) $produs->ID_Produs);
        $this->valideazaStoc($produs, $cantitate, $stoc);
        $this->creeazaIesire($comanda, $produs, $managerId, $cantitate, $documentIesire);
        $stoc->Cantitate = (int) $stoc->Cantitate - $cantitate;
        $stoc->save();
    }

    protected function valideazaStoc(Produs $produs, int $cantitate, Stoc $stoc): void
    {
        if ((int) $stoc->Cantitate >= $cantitate) {
            return;
        }

        throw StocInsuficientException::pentruProdus(
            $produs,
            $cantitate,
            (int) $stoc->Cantitate
        );
    }

    protected function cantitateRamasa(Comanda $comanda, Produs $produs): int
    {
        $livrata = (int) GestionareIesire::where('ID_Comanda', $comanda->ID_Comanda)
            ->where('ID_Produs', $produs->ID_Produs)
            ->sum('Cantitate');

        return (int) $produs->pivot->Cantitate_Comandata - $livrata;
    }

    protected function stocBlocat(int $idProdus): Stoc
    {
        Stoc::firstOrCreate(['ID_Produs' => $idProdus], ['Cantitate' => 0]);

        return Stoc::whereKey($idProdus)->lockForUpdate()->firstOrFail();
    }

    protected function creeazaIesire(
        Comanda $comanda,
        Produs $produs,
        int $managerId,
        int $cantitate,
        ?string $documentIesire
    ): void {
        GestionareIesire::create([
            'ID_Comanda' => $comanda->ID_Comanda,
            'ID_Produs' => $produs->ID_Produs,
            'ID_Utilizator' => $managerId,
            'Data_Iesire' => now(),
            'Cantitate' => $cantitate,
            'Document_Iesire' => $documentIesire,
        ]);
    }
}
