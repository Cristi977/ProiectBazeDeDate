<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreComandaRequest;
use App\Http\Requests\StoreLivrareRequest;
use App\Models\AlertaMaterial;
use App\Models\Comanda;
use App\Models\Produs;
use App\Services\ComandaService;
use App\Services\LivrareService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ManagerController extends Controller
{
    public function __construct(
        private ComandaService $comandaService,
        private LivrareService $livrareService
    ) {
    }

    public function index(): View
    {
        $comenzi = Comanda::with(['manager', 'produse', 'productii', 'iesiri'])
            ->orderByDesc('ID_Comanda')
            ->get();
        $alerte = AlertaMaterial::with(['material', 'comanda'])
            ->where('Stare', 'Activa')
            ->orderByDesc('Data_Generare')
            ->get();
        $produse = Produs::with('stoc')->where('Activ', 1)->orderBy('Nume')->get();

        return view('manager.index', compact('comenzi', 'alerte', 'produse'));
    }

    public function storeComanda(StoreComandaRequest $request): RedirectResponse
    {
        $date = $request->validated();
        $linii = $date['produse'];
        unset($date['produse']);
        $comanda = $this->comandaService->creeazaComanda($date, $linii, (int) Auth::id());

        return back()->with(
            'success',
            'Comanda #' . $comanda->ID_Comanda . ' a fost creata. Total: '
                . number_format($comanda->calculeazaPretTotal(), 2, ',', '.')
        );
    }

    public function lanseazaComanda(Comanda $comanda): RedirectResponse
    {
        $rezultat = $this->comandaService->lanseazaInProductie($comanda);

        if ($rezultat['succes']) {
            return back()->with('success', 'Comanda a fost lansata in productie.');
        }

        return back()
            ->withErrors(['productie' => 'Stoc insuficient pentru una sau mai multe materiale.'])
            ->with('deficite', $rezultat['deficite']);
    }

    public function anuleazaComanda(Comanda $comanda): RedirectResponse
    {
        $this->comandaService->anuleazaComanda($comanda);

        return back()->with('success', 'Comanda a fost anulata.');
    }

    public function livreazaComanda(
        StoreLivrareRequest $request,
        Comanda $comanda
    ): RedirectResponse {
        $this->livrareService->livreazaComanda(
            $comanda,
            (int) Auth::id(),
            $request->validated()['Document_Iesire'] ?? null
        );

        return back()->with('success', 'Comanda a fost livrata.');
    }

    public function rezolvaAlerta(AlertaMaterial $alerta): RedirectResponse
    {
        $this->comandaService->rezolvaAlerta($alerta, (int) Auth::id());

        return back()->with('success', 'Alerta a fost rezolvata.');
    }
}
