<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIntrareMaterialRequest;
use App\Http\Requests\StoreMaterialRequest;
use App\Http\Requests\StoreProdusRequest;
use App\Models\Material;
use App\Models\Produs;
use App\Services\CatalogTehnologicService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InginerController extends Controller
{
    public function __construct(private CatalogTehnologicService $catalogService)
    {
    }

    public function index(): View
    {
        $produse = Produs::with(['materiale', 'pasiPrelucrare', 'stoc'])
            ->orderBy('Nume')
            ->get();
        $materiale = Material::with('intrari')->orderBy('Nume')->get();

        return view('inginer.index', compact('produse', 'materiale'));
    }

    public function storeProdus(StoreProdusRequest $request): RedirectResponse
    {
        $this->salveazaProdus($request->validated());

        return back()->with('success', 'Produsul a fost salvat.');
    }

    public function updateProdus(StoreProdusRequest $request, Produs $produs): RedirectResponse
    {
        $this->salveazaProdus($request->validated(), $produs);

        return back()->with('success', 'Produsul a fost actualizat.');
    }

    public function storeMaterial(StoreMaterialRequest $request): RedirectResponse
    {
        $this->catalogService->inregistreazaMaterial($request->validated());

        return back()->with('success', 'Materialul a fost salvat.');
    }

    public function storeIntrareMaterial(StoreIntrareMaterialRequest $request): RedirectResponse
    {
        $this->catalogService->inregistreazaIntrareMaterial(
            $request->validated(),
            (int) Auth::id()
        );

        return back()->with('success', 'Intrarea de material a fost inregistrata.');
    }

    protected function salveazaProdus(array $date, ?Produs $produs = null): Produs
    {
        $retetar = $date['retetar'];
        $pasi = $date['pasi'];
        unset($date['retetar'], $date['pasi']);

        if ($produs) {
            $date['ID_Produs'] = $produs->ID_Produs;
        }

        return $this->catalogService->salveazaProdusComplet(
            $date,
            $retetar,
            $pasi,
            (int) Auth::id()
        );
    }
}
