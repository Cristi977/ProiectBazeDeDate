<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Comanda;
use App\Models\Material;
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

DB::beginTransaction();

try {
    $roleIds = [];
    foreach (['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'] as $role) {
        $roleIds[$role] = DB::table('roluri')->insertGetId(['Nume' => $role, 'Descriere' => 'Smoke']);
    }

    $userIds = [];
    foreach ($roleIds as $role => $roleId) {
        $userIds[$role] = DB::table('utilizatori')->insertGetId([
            'ID_Rol' => $roleId,
            'Nume' => $role . ' Smoke',
            'Email' => strtolower($role) . '.smoke@example.test',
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
        'Cod_Material' => 'MAT-1',
        'Nume' => 'Otel',
        'Unitate_Masura' => 'kg',
        'Prag_Minim' => 5,
    ]);
    $intrare = $catalog->inregistreazaIntrareMaterial([
        'ID_Material' => $material->ID_Material,
        'Data_Intrare' => now()->toDateTimeString(),
        'Furnizor' => 'Furnizor SRL',
        'Document_Intrare' => 'NIR-1',
        'Cantitate' => 100,
        'Cost_Unitar' => 10,
    ], (int) $inginer->ID_Utilizator);
    $produs = $catalog->salveazaProdusComplet([
        'Cod_Produs' => 'PROD-1',
        'Nume' => 'Piesa',
        'Pret_Unitate' => 100,
    ], [
        ['ID_Material' => $material->ID_Material, 'Cantitate_Standard' => 2],
    ], [
        ['Nume_Proces' => 'Taiere', 'Timp_Standard' => 1, 'Pret_Ora_Standard' => 50, 'Masina' => 'M1'],
    ], (int) $inginer->ID_Utilizator);

    $manager = $setUser('Manager_Comenzi');
    $comenzi = app(ComandaService::class);
    $comanda = $comenzi->creeazaComanda([
        'Client' => 'Client Test',
        'Data_Inregistrare' => now()->toDateString(),
        'Termen_Limita' => now()->addDays(3)->toDateString(),
    ], [
        ['ID_Produs' => $produs->ID_Produs, 'Cantitate_Comandata' => 3],
    ], (int) $manager->ID_Utilizator);
    $lansare = $comenzi->lanseazaInProductie($comanda);
    if (! $lansare['succes']) {
        throw new RuntimeException('Launch failed unexpectedly.');
    }

    $operator = $setUser('Operator_Productie');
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
        throw new RuntimeException('Order did not reach Finalizata after reception.');
    }

    $setUser('Manager_Comenzi');
    app(LivrareService::class)->livreazaComanda(
        $comanda,
        (int) $manager->ID_Utilizator,
        'AVIZ-1'
    );
    $comanda->refresh();
    if ($comanda->Stare !== 'Livrata') {
        throw new RuntimeException('Order did not reach Livrata after delivery.');
    }

    $comandaDeficit = $comenzi->creeazaComanda([
        'Client' => 'Client Deficit',
        'Data_Inregistrare' => now()->toDateString(),
        'Termen_Limita' => now()->addDays(3)->toDateString(),
    ], [
        ['ID_Produs' => $produs->ID_Produs, 'Cantitate_Comandata' => 50],
    ], (int) $manager->ID_Utilizator);
    $deficit = $comenzi->lanseazaInProductie($comandaDeficit);
    if ($deficit['succes'] || $deficit['deficite'] === []) {
        throw new RuntimeException('Deficit path did not produce alerts.');
    }

    echo 'SMOKE OK: product=' . $produs->ID_Produs
        . ' order=' . $comanda->ID_Comanda
        . ' status=' . $comanda->Stare
        . ' deficit_materials=' . count($deficit['deficite']) . PHP_EOL;
} finally {
    DB::rollBack();
    Auth::forgetGuards();
}
