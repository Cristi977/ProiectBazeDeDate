<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\AdminController;
use App\Http\Controllers\InginerController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\OperatorController;
use App\Models\Comanda;
use App\Models\Productie;
use App\Models\Utilizator;
use App\Services\CatalogTehnologicService;
use App\Services\ComandaService;
use App\Services\ExecutieProductieService;
use App\Services\LivrareService;
use App\Services\ReceptieService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ViewErrorBag;

config(['session.driver' => 'array']);
view()->share('errors', new ViewErrorBag());

function renderDashboard(string $controller): void
{
    $view = app($controller)->index();

    if (trim($view->render()) === '') {
        throw new RuntimeException('Empty dashboard rendered by ' . $controller);
    }
}

DB::beginTransaction();

try {
    $roleIds = [];
    foreach (['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'] as $role) {
        $roleIds[$role] = DB::table('roluri')->insertGetId([
            'Nume' => $role,
            'Descriere' => 'Faza 4 smoke',
        ]);
    }

    $userIds = [];
    foreach ($roleIds as $role => $roleId) {
        $userIds[$role] = DB::table('utilizatori')->insertGetId([
            'ID_Rol' => $roleId,
            'Nume' => $role . ' Smoke',
            'Email' => strtolower($role) . '.faza4@example.test',
            'Parola_Hash' => Hash::make('secret123'),
            'Activ' => 1,
        ]);
    }

    $setUser = function (string $role) use ($userIds): Utilizator {
        $user = Utilizator::with('rol')->findOrFail($userIds[$role]);
        Auth::setUser($user);

        return $user;
    };

    $inginer = $setUser('Inginer_Productie');
    $catalog = app(CatalogTehnologicService::class);
    $material = $catalog->inregistreazaMaterial([
        'Cod_Material' => 'MAT-F4',
        'Nume' => 'Otel F4',
        'Unitate_Masura' => 'kg',
        'Prag_Minim' => 5,
    ]);
    $intrare = $catalog->inregistreazaIntrareMaterial([
        'ID_Material' => $material->ID_Material,
        'Data_Intrare' => now()->toDateTimeString(),
        'Furnizor' => 'Furnizor F4',
        'Document_Intrare' => 'NIR-F4',
        'Cantitate' => 100,
        'Cost_Unitar' => 10,
    ], (int) $inginer->ID_Utilizator);
    $produs = $catalog->salveazaProdusComplet([
        'Cod_Produs' => 'PROD-F4',
        'Nume' => 'Piesa F4',
        'Pret_Unitate' => 100,
        'Activ' => 1,
    ], [
        ['ID_Material' => $material->ID_Material, 'Cantitate_Standard' => 2],
    ], [
        ['Nume_Proces' => 'Taiere F4', 'Timp_Standard' => 1, 'Pret_Ora_Standard' => 50, 'Masina' => 'M1'],
    ], (int) $inginer->ID_Utilizator);

    $setUser('Administrator');
    renderDashboard(AdminController::class);

    $setUser('Inginer_Productie');
    renderDashboard(InginerController::class);

    $manager = $setUser('Manager_Comenzi');
    $comenzi = app(ComandaService::class);
    $comanda = $comenzi->creeazaComanda([
        'Client' => 'Client F4',
        'Data_Inregistrare' => now()->toDateString(),
        'Termen_Limita' => now()->addDays(3)->toDateString(),
    ], [
        ['ID_Produs' => $produs->ID_Produs, 'Cantitate_Comandata' => 3],
    ], (int) $manager->ID_Utilizator);
    renderDashboard(ManagerController::class);

    $lansare = $comenzi->lanseazaInProductie($comanda);
    if (! $lansare['succes']) {
        throw new RuntimeException('Launch failed.');
    }

    $operator = $setUser('Operator_Productie');
    renderDashboard(OperatorController::class);

    $lot = Productie::where('ID_Comanda', $comanda->ID_Comanda)->firstOrFail();
    app(ExecutieProductieService::class)->raporteazaPasCurent($lot, [
        'Data_Raportare' => now()->toDateTimeString(),
        'Timp_Prelucrare' => 2,
        'Cantitate_Buna' => 3,
        'Rebuturi' => 0,
    ], [
        ['ID_Intrare' => $intrare->ID_Intrare, 'Cantitate_Consumata' => 6, 'Cantitate_Rebut' => 0],
    ], (int) $operator->ID_Utilizator);

    $lot->refresh();
    app(ReceptieService::class)->inregistreazaReceptie(
        $lot,
        3,
        (int) $operator->ID_Utilizator
    );
    $comanda->refresh();

    if ($comanda->Stare !== 'Finalizata') {
        throw new RuntimeException('Order not finalized after reception.');
    }

    renderDashboard(OperatorController::class);

    $setUser('Manager_Comenzi');
    renderDashboard(ManagerController::class);
    app(LivrareService::class)->livreazaComanda(
        $comanda,
        (int) $manager->ID_Utilizator,
        'AVIZ-F4'
    );
    $comanda->refresh();

    if ($comanda->Stare !== 'Livrata') {
        throw new RuntimeException('Order not delivered.');
    }

    renderDashboard(ManagerController::class);

    echo 'PHASE 4 RENDER SMOKE PASSED: order=' . $comanda->ID_Comanda
        . ' status=' . $comanda->Stare . PHP_EOL;
} finally {
    DB::rollBack();
    Auth::forgetGuards();
}
