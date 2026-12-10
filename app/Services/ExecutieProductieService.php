<?php

namespace App\Services;

use App\Exceptions\OperatiuneInvalidaException;
use App\Models\ConsumMaterial;
use App\Models\ExecutieOperatie;
use App\Models\IntrareMaterial;
use App\Models\Material;
use App\Models\PasPrelucrare;
use App\Models\Productie;
use Illuminate\Support\Facades\DB;

class ExecutieProductieService
{
    public function __construct(private AlertaMaterialService $alertaService)
    {
    }

    public function raporteazaPasCurent(
        Productie $lot,
        array $dateExecutie,
        array $consumuriLoturi,
        int $operatorId
    ): ExecutieOperatie {
        return DB::transaction(
            fn (): ExecutieOperatie => $this->executaRaportarea(
                $lot,
                $dateExecutie,
                $consumuriLoturi,
                $operatorId
            )
        );
    }

    protected function executaRaportarea(
        Productie $lot,
        array $dateExecutie,
        array $consumuriLoturi,
        int $operatorId
    ): ExecutieOperatie {
        $this->valideazaLot($lot);
        $pas = PasPrelucrare::findOrFail($lot->ID_Pas_Curent);
        $executie = $this->creeazaExecutie($lot, $pas, $dateExecutie, $operatorId);

        foreach ($consumuriLoturi as $consum) {
            $this->consumaLot($executie, $lot, $consum);
        }

        $this->verificaPraguri($lot, $consumuriLoturi);
        $this->avanseazaLot($lot, $pas);

        return $executie;
    }

    protected function valideazaLot(Productie $lot): void
    {
        if ($lot->Stare !== 'In_lucru' || $lot->ID_Pas_Curent === null) {
            throw OperatiuneInvalidaException::pentru(
                'Lotul nu este in lucru sau nu are un pas curent.'
            );
        }
    }

    protected function creeazaExecutie(
        Productie $lot,
        PasPrelucrare $pas,
        array $date,
        int $operatorId
    ): ExecutieOperatie {
        return ExecutieOperatie::create([
            'ID_Productie' => $lot->ID_Productie,
            'ID_Produs' => $lot->ID_Produs,
            'ID_Pas' => $pas->ID_Pas,
            'ID_Operator' => $operatorId,
            'Data_Raportare' => $date['Data_Raportare'] ?? now(),
            'Timp_Prelucrare' => $date['Timp_Prelucrare'],
            'Tarif_Orar_Aplicat' => $pas->Pret_Ora_Standard,
            'Cantitate_Buna' => $date['Cantitate_Buna'] ?? 0,
            'Rebuturi' => $date['Rebuturi'] ?? 0,
            'Observatii' => $date['Observatii'] ?? null,
        ]);
    }

    protected function consumaLot(
        ExecutieOperatie $executie,
        Productie $lot,
        array $consum
    ): void {
        $intrare = IntrareMaterial::whereKey($consum['ID_Intrare'])
            ->lockForUpdate()
            ->firstOrFail();

        $this->valideazaConsum($intrare, $lot, $consum);

        ConsumMaterial::create([
            'ID_Executie' => $executie->ID_Executie,
            'ID_Intrare' => $intrare->ID_Intrare,
            'Cantitate_Consumata' => $consum['Cantitate_Consumata'],
            'Cantitate_Rebut' => $consum['Cantitate_Rebut'] ?? 0,
        ]);
    }

    protected function valideazaConsum(
        IntrareMaterial $intrare,
        Productie $lot,
        array $consum
    ): void {
        $this->valideazaRetetar($intrare, $lot);
        $cantitate = (float) ($consum['Cantitate_Consumata'] ?? 0);
        $rebut = (float) ($consum['Cantitate_Rebut'] ?? 0);
        $this->valideazaCantitati($cantitate, $rebut, $this->cantitateRamasaLot($intrare));
    }

    protected function valideazaRetetar(IntrareMaterial $intrare, Productie $lot): void
    {
        if (! $this->apartineRetetarului((int) $lot->ID_Produs, (int) $intrare->ID_Material)) {
            throw OperatiuneInvalidaException::pentru(
                'Materialul consumat nu face parte din retetarul produsului.'
            );
        }
    }

    protected function valideazaCantitati(float $cantitate, float $rebut, float $ramas): void
    {
        if ($cantitate <= 0 || $rebut < 0 || $rebut > $cantitate) {
            throw OperatiuneInvalidaException::pentru('Cantitatile de consum sunt invalide.');
        }

        if ($ramas < $cantitate) {
            throw OperatiuneInvalidaException::pentru(
                'Cantitatea consumata depaseste stocul ramas din lot.'
            );
        }
    }

    protected function cantitateRamasaLot(IntrareMaterial $intrare): float
    {
        $consumata = (float) $intrare->consumuri()->sum('Cantitate_Consumata');

        return (float) $intrare->Cantitate - $consumata;
    }

    protected function apartineRetetarului(int $idProdus, int $idMaterial): bool
    {
        return DB::table('retetar')
            ->where('ID_Produs', $idProdus)
            ->where('ID_Material', $idMaterial)
            ->exists();
    }

    protected function verificaPraguri(Productie $lot, array $consumuri): void
    {
        foreach ($this->materialeConsumate($consumuri) as $material) {
            if ((float) $material->stocDisponibil() < (float) $material->Prag_Minim) {
                $this->alertaService->creeazaPentruPrag($lot, $material);
            }
        }
    }

    protected function materialeConsumate(array $consumuri): iterable
    {
        if ($consumuri === []) {
            return collect();
        }

        $intrariIds = array_column($consumuri, 'ID_Intrare');
        $materialeIds = IntrareMaterial::whereIn('ID_Intrare', $intrariIds)
            ->pluck('ID_Material')
            ->unique();

        return Material::whereIn('ID_Material', $materialeIds)->get();
    }

    protected function avanseazaLot(Productie $lot, PasPrelucrare $pas): void
    {
        $urmator = PasPrelucrare::where('ID_Produs', $lot->ID_Produs)
            ->where('Ordine_Executie', '>', $pas->Ordine_Executie)
            ->orderBy('Ordine_Executie')
            ->first();

        if ($urmator) {
            $lot->ID_Pas_Curent = $urmator->ID_Pas;
            $lot->save();

            return;
        }

        $this->finalizeazaLot($lot);
    }

    protected function finalizeazaLot(Productie $lot): void
    {
        $lot->ID_Pas_Curent = null;
        $lot->Stare = 'Finalizata';
        $lot->Data_Finalizare = now();
        $lot->save();
    }
}
