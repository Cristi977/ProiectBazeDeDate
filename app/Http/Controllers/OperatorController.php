<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExecutieOperatieRequest;
use App\Http\Requests\StoreReceptieRequest;
use App\Models\IntrareMaterial;
use App\Models\Productie;
use App\Services\ExecutieProductieService;
use App\Services\ReceptieService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OperatorController extends Controller
{
    public function __construct(
        private ExecutieProductieService $executieService,
        private ReceptieService $receptieService
    ) {
    }

    public function index(): View
    {
        $loturiInLucru = Productie::with(['produs', 'comanda', 'pasCurent'])
            ->where('Stare', 'In_lucru')
            ->orderBy('Data_Inceput')
            ->get();
        $loturiFinalizate = Productie::with(['produs', 'comanda', 'receptii'])
            ->where('Stare', 'Finalizata')
            ->orderByDesc('Data_Finalizare')
            ->get();
        $loturiMateriale = $this->loturiMaterialeDisponibile();

        return view('operator.index', compact(
            'loturiInLucru',
            'loturiFinalizate',
            'loturiMateriale'
        ));
    }

    protected function loturiMaterialeDisponibile()
    {
        return IntrareMaterial::with(['material', 'consumuri'])
            ->orderBy('ID_Material')
            ->get()
            ->filter(fn (IntrareMaterial $lot): bool => $lot->cantitateRamasaLot() > 0)
            ->values();
    }

    public function raporteazaExecutie(StoreExecutieOperatieRequest $request): RedirectResponse
    {
        $date = $request->validated();
        $lot = Productie::findOrFail($date['ID_Productie']);
        $consumuri = $date['consumuri'] ?? [];
        unset($date['consumuri'], $date['ID_Productie']);
        $this->executieService->raporteazaPasCurent($lot, $date, $consumuri, (int) Auth::id());

        return back()->with('success', 'Executia a fost raportata.');
    }

    public function inregistreazaReceptie(StoreReceptieRequest $request): RedirectResponse
    {
        $date = $request->validated();
        $lot = Productie::findOrFail($date['ID_Productie']);
        $this->receptieService->inregistreazaReceptie(
            $lot,
            (int) $date['Cantitate'],
            (int) Auth::id()
        );

        return back()->with('success', 'Receptia a fost inregistrata.');
    }
}
