<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Utilizator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

config(['session.driver' => 'array']);

function requestPath(string $path): Symfony\Component\HttpFoundation\Response
{
    $kernel = app(Illuminate\Contracts\Http\Kernel::class);

    return $kernel->handle(Request::create($path, 'GET'));
}

DB::beginTransaction();

try {
    $roleIds = [];
    foreach (['Administrator', 'Inginer_Productie', 'Manager_Comenzi', 'Operator_Productie'] as $role) {
        $roleIds[$role] = DB::table('roluri')->insertGetId([
            'Nume' => $role,
            'Descriere' => 'Route smoke',
        ]);
    }

    $users = [];
    foreach ($roleIds as $role => $roleId) {
        $id = DB::table('utilizatori')->insertGetId([
            'ID_Rol' => $roleId,
            'Nume' => $role . ' Route',
            'Email' => strtolower($role) . '.route@example.test',
            'Parola_Hash' => Hash::make('secret123'),
            'Activ' => 1,
        ]);
        $users[$role] = Utilizator::with('rol')->findOrFail($id);
    }

    Auth::forgetGuards();
    $login = requestPath('/login');

    if ($login->getStatusCode() !== 200) {
        throw new RuntimeException('Guest login page failed with ' . $login->getStatusCode());
    }

    $guestAdmin = requestPath('/admin');

    if ($guestAdmin->getStatusCode() !== 302 || ! str_contains((string) $guestAdmin->headers->get('Location'), '/login')) {
        throw new RuntimeException('Guest admin access was not redirected to login.');
    }

    $expected = [
        'Administrator' => ['/admin', 'Administrare'],
        'Inginer_Productie' => ['/inginer', 'Catalog tehnologic'],
        'Manager_Comenzi' => ['/manager', 'Comenzi si livrari'],
        'Operator_Productie' => ['/operator', 'Atelier de productie'],
    ];

    foreach ($expected as $role => [$path, $marker]) {
        Auth::setUser($users[$role]);
        $response = requestPath($path);

        if ($response->getStatusCode() !== 200) {
            throw new RuntimeException($role . ' dashboard failed with ' . $response->getStatusCode());
        }

        if (! str_contains($response->getContent(), $marker)) {
            throw new RuntimeException($role . ' dashboard missing marker: ' . $marker);
        }
    }

    Auth::setUser($users['Operator_Productie']);
    $forbidden = requestPath('/admin');

    if ($forbidden->getStatusCode() !== 403) {
        throw new RuntimeException('Cross-role access was not forbidden, got ' . $forbidden->getStatusCode());
    }

    echo 'PHASE 4 HTTP ROUTE SMOKE PASSED' . PHP_EOL;
} finally {
    DB::rollBack();
    Auth::forgetGuards();
}
