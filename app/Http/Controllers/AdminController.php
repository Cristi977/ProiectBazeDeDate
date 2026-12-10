<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUtilizatorRequest;
use App\Http\Requests\UpdateUtilizatorRequest;
use App\Models\Rol;
use App\Models\Utilizator;
use App\Services\UtilizatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function __construct(private UtilizatorService $utilizatorService)
    {
    }

    public function index(): View
    {
        $utilizatori = Utilizator::with('rol')->orderBy('Nume')->get();
        $roluri = Rol::withCount('utilizatori')->orderBy('Nume')->get();

        return view('admin.index', compact('utilizatori', 'roluri'));
    }

    public function storeUtilizator(StoreUtilizatorRequest $request): RedirectResponse
    {
        $this->utilizatorService->creeazaUtilizator($request->validated());

        return back()->with('success', 'Utilizatorul a fost creat.');
    }

    public function updateUtilizator(
        UpdateUtilizatorRequest $request,
        Utilizator $utilizator
    ): RedirectResponse {
        $this->utilizatorService->actualizeazaUtilizator($utilizator, $request->validated());

        return back()->with('success', 'Utilizatorul a fost actualizat.');
    }

    public function toggleActiv(Utilizator $utilizator): RedirectResponse
    {
        $this->utilizatorService->comutaStareActiv($utilizator, (int) Auth::id());

        return back()->with('success', 'Starea utilizatorului a fost modificata.');
    }
}
