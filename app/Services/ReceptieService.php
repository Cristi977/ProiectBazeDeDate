<?php

namespace App\Services;

use App\Exceptions\OperatiuneInvalidaException;
use App\Models\Comanda;
use App\Models\Productie;
use App\Models\Receptie;
use App\Models\Stoc;
use Illuminate\Support\Facades\DB;

class ReceptieService
{
    public function inregistreazaReceptie(
        Productie $lot,
        int $cantitate,
        int $operatorId
    ): Receptie {
        return DB::transaction(
            fn (): Receptie => $this->executaReceptia($lot, $cantitate, $operatorId)
        );
    }

    protected function executaReceptia(
        Productie $lot,
        int $cantitate,
        int $operatorId
    ): Receptie {
        $this->valideazaReceptie($lot, $cantitate);
        $receptie = Receptie::create([
            'ID_Productie' => $lot->ID_Productie,
            'ID_Comanda' => $lot->ID_Comanda,
            'ID_Utilizator' => $operatorId,
            'Data_Receptie' => now(),
            'Cantitate' => $cantitate,
        ]);

        $this->incrementeazaStoc((int) $lot->ID_Produs, $cantitate);
        $this->finalizeazaComandaDacaGata($lot);

        return $receptie;
    }

    protected function valideazaReceptie(Productie $lot, int $cantitate): void
    {
        if ($lot->Stare !== 'Finalizata') {
            throw OperatiuneInvalidaException::pentru(
                'Receptia este permisa doar pentru loturile finalizate.'
            );
        }

        if ($cantitate <= 0) {
            throw OperatiuneInvalidaException::pentru('Cantitatea receptionata trebuie sa fie pozitiva.');
        }

        $receptat = (int) Receptie::where('ID_Productie', $lot->ID_Productie)->sum('Cantitate');

        if ($receptat + $cantitate > (int) $lot->Cantitate_Planificata) {
            throw OperatiuneInvalidaException::pentru(
                'Cantitatea receptionata depaseste cantitatea planificata a lotului.'
            );
        }
    }

    protected function incrementeazaStoc(int $idProdus, int $cantitate): void
    {
        $stoc = Stoc::firstOrCreate(['ID_Produs' => $idProdus], ['Cantitate' => 0]);
        $stoc->Cantitate = (int) $stoc->Cantitate + $cantitate;
        $stoc->save();
    }

    protected function finalizeazaComandaDacaGata(Productie $lot): void
    {
        if (! $this->toateLoturileFinalizate((int) $lot->ID_Comanda)) {
            return;
        }

        if (! $this->comandaReceptionataComplet((int) $lot->ID_Comanda)) {
            return;
        }

        $comanda = Comanda::find($lot->ID_Comanda);

        if (! $comanda || $comanda->Stare !== 'Productie') {
            return;
        }

        $comanda->Stare = 'Finalizata';
        $comanda->save();
    }

    protected function toateLoturileFinalizate(int $idComanda): bool
    {
        return ! Productie::where('ID_Comanda', $idComanda)
            ->where('Stare', '!=', 'Finalizata')
            ->exists();
    }

    protected function comandaReceptionataComplet(int $idComanda): bool
    {
        $receptat = (int) Receptie::where('ID_Comanda', $idComanda)->sum('Cantitate');
        $comandat = (int) DB::table('detalii_comanda')
            ->where('ID_Comanda', $idComanda)
            ->sum('Cantitate_Comandata');

        return $receptat >= $comandat;
    }
}
