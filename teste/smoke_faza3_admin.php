<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Exceptions\OperatiuneInvalidaException;
use App\Models\AlertaMaterial;
use App\Models\Stoc;
use App\Models\Utilizator;
use App\Services\CatalogTehnologicService;
use App\Services\ComandaService;
use App\Services\UtilizatorService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

DB::beginTransaction();

try {
    $roleIds = [];
    foreach (['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'] as $role) {
        $roleIds[$role] = DB::table('roluri')->insertGetId([
            'Nume' => $role,
            'Descriere' => 'Admin smoke',
        ]);
    }

    $adminId = DB::table('utilizatori')->insertGetId([
        'ID_Rol' => $roleIds['Administrator'],
        'Nume' => 'Admin Smoke',
        'Email' => 'admin.smoke@example.test',
        'Parola_Hash' => Hash::make('secret123'),
        'Activ' => 1,
    ]);
    $admin = Utilizator::with('rol')->findOrFail($adminId);
    Auth::setUser($admin);

    $userService = app(UtilizatorService::class);
    $created = $userService->creeazaUtilizator([
        'ID_Rol' => $roleIds['Operator_Productie'],
        'Nume' => 'Operator Nou',
        'Email' => 'Operator.Nou@Example.Test',
        'Parola' => 'parola123',
    ]);

    if ($created->Email !== 'operator.nou@example.test' || ! Hash::check('parola123', $created->Parola_Hash)) {
        throw new RuntimeException('User creation did not hash password or normalize email.');
    }

    $updated = $userService->actualizeazaUtilizator($created, [
        'ID_Rol' => $roleIds['Manager_Comenzi'],
        'Nume' => 'Manager Nou',
        'Email' => 'manager.nou@example.test',
        'Activ' => 0,
        'Parola' => 'parola456',
    ]);

    if ((int) $updated->ID_Rol !== $roleIds['Manager_Comenzi'] || (bool) $updated->Activ) {
        throw new RuntimeException('User update did not apply role/active changes.');
    }

    if (! Hash::check('parola456', $updated->Parola_Hash)) {
        throw new RuntimeException('User update did not re-hash password.');
    }

    $userService->comutaStareActiv($updated, $adminId);

    if (! (bool) $updated->Activ) {
        throw new RuntimeException('Activation toggle failed.');
    }

    try {
        $userService->comutaStareActiv($admin, $adminId);
        throw new RuntimeException('Self-deactivation was not blocked.');
    } catch (OperatiuneInvalidaException $exception) {
        // Expected.
    }

    $inginerId = DB::table('utilizatori')->insertGetId([
        'ID_Rol' => $roleIds['Inginer_Productie'],
        'Nume' => 'Inginer Smoke',
        'Email' => 'inginer.smoke@example.test',
        'Parola_Hash' => Hash::make('secret123'),
        'Activ' => 1,
    ]);
    $inginer = Utilizator::with('rol')->findOrFail($inginerId);
    Auth::setUser($inginer);

    $catalog = app(CatalogTehnologicService::class);
    $material = $catalog->inregistreazaMaterial([
        'Cod_Material' => 'MAT-ADMIN',
        'Nume' => 'Aluminiu',
        'Unitate_Masura' => 'kg',
        'Prag_Minim' => 2,
    ]);
    $produs = $catalog->salveazaProdusComplet([
        'Cod_Produs' => 'PROD-ADMIN',
        'Nume' => 'Suport',
        'Pret_Unitate' => 50,
        'Activ' => 1,
    ], [
        ['ID_Material' => $material->ID_Material, 'Cantitate_Standard' => 1],
    ], [
        ['Nume_Proces' => 'Taiere', 'Timp_Standard' => 1, 'Pret_Ora_Standard' => 40, 'Masina' => 'M1'],
    ], $inginerId);

    $produsActualizat = $catalog->salveazaProdusComplet([
        'ID_Produs' => $produs->ID_Produs,
        'Cod_Produs' => 'PROD-ADMIN',
        'Nume' => 'Suport revizuit',
        'Pret_Unitate' => 75,
        'Activ' => 0,
    ], [
        ['ID_Material' => $material->ID_Material, 'Cantitate_Standard' => 2],
    ], [
        ['Nume_Proces' => 'Taiere', 'Timp_Standard' => 1, 'Pret_Ora_Standard' => 40, 'Masina' => 'M1'],
        ['Nume_Proces' => 'Vopsire', 'Timp_Standard' => 2, 'Pret_Ora_Standard' => 55, 'Masina' => 'M2'],
    ], $inginerId);

    if ($produsActualizat->Nume !== 'Suport revizuit' || (bool) $produsActualizat->Activ) {
        throw new RuntimeException('Product update did not apply fields.');
    }

    if ($produsActualizat->pasiPrelucrare->pluck('Ordine_Executie')->all() !== [1, 2]) {
        throw new RuntimeException('Product steps were not renumbered sequentially.');
    }

    if ((int) Stoc::whereKey($produs->ID_Produs)->value('Cantitate') !== 0) {
        throw new RuntimeException('Initial stock was not zero.');
    }

    $manager = Utilizator::with('rol')->findOrFail($updated->ID_Utilizator);
    Auth::setUser($manager);
    $comenzi = app(ComandaService::class);
    $comanda = $comenzi->creeazaComanda([
        'Client' => 'Client Admin Smoke',
        'Data_Inregistrare' => now()->toDateString(),
        'Termen_Limita' => now()->addDays(2)->toDateString(),
    ], [
        ['ID_Produs' => $produs->ID_Produs, 'Cantitate_Comandata' => 10],
    ], (int) $manager->ID_Utilizator);

    $rezultat = $comenzi->lanseazaInProductie($comanda);

    if ($rezultat['succes'] || $rezultat['deficite'] === []) {
        throw new RuntimeException('Insufficient-stock launch did not return deficits.');
    }

    $alerta = AlertaMaterial::where('ID_Comanda', $comanda->ID_Comanda)
        ->where('Stare', 'Activa')
        ->firstOrFail();
    $comenzi->rezolvaAlerta($alerta, (int) $manager->ID_Utilizator);

    if ($alerta->Stare !== 'Rezolvata' || $alerta->Data_Rezolvare === null) {
        throw new RuntimeException('Alert resolution did not persist.');
    }

    $comenzi->anuleazaComanda($comanda->refresh());

    if ($comanda->Stare !== 'Anulata') {
        throw new RuntimeException('Order cancellation failed.');
    }

    echo 'PHASE 3 ADMIN/CATALOG ALERT SMOKE PASSED' . PHP_EOL;
} finally {
    DB::rollBack();
    Auth::forgetGuards();
}
