<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InginerController;
use App\Http\Controllers\ManagerController;
use App\Http\Controllers\OperatorController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:Administrator'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('dashboard');
        Route::post('/utilizatori', [AdminController::class, 'storeUtilizator'])
            ->name('utilizatori.store');
        Route::put('/utilizatori/{utilizator}', [AdminController::class, 'updateUtilizator'])
            ->name('utilizatori.update');
        Route::post('/utilizatori/{utilizator}/toggle', [AdminController::class, 'toggleActiv'])
            ->name('utilizatori.toggle');
    });

Route::middleware(['auth', 'role:Inginer_Productie'])
    ->prefix('inginer')
    ->name('inginer.')
    ->group(function () {
        Route::get('/', [InginerController::class, 'index'])->name('dashboard');
        Route::post('/produse', [InginerController::class, 'storeProdus'])
            ->name('produse.store');
        Route::put('/produse/{produs}', [InginerController::class, 'updateProdus'])
            ->name('produse.update');
        Route::post('/materiale', [InginerController::class, 'storeMaterial'])
            ->name('materiale.store');
        Route::post('/intrari', [InginerController::class, 'storeIntrareMaterial'])
            ->name('intrari.store');
    });

Route::middleware(['auth', 'role:Manager_Comenzi'])
    ->prefix('manager')
    ->name('manager.')
    ->group(function () {
        Route::get('/', [ManagerController::class, 'index'])->name('dashboard');
        Route::post('/comenzi', [ManagerController::class, 'storeComanda'])
            ->name('comenzi.store');
        Route::post('/comenzi/{comanda}/lanseaza', [ManagerController::class, 'lanseazaComanda'])
            ->name('comenzi.lanseaza');
        Route::post('/comenzi/{comanda}/anuleaza', [ManagerController::class, 'anuleazaComanda'])
            ->name('comenzi.anuleaza');
        Route::post('/comenzi/{comanda}/livreaza', [ManagerController::class, 'livreazaComanda'])
            ->name('comenzi.livreaza');
        Route::post('/alerte/{alerta}/rezolva', [ManagerController::class, 'rezolvaAlerta'])
            ->name('alerte.rezolva');
    });

Route::middleware(['auth', 'role:Operator_Productie'])
    ->prefix('operator')
    ->name('operator.')
    ->group(function () {
        Route::get('/', [OperatorController::class, 'index'])->name('dashboard');
        Route::post('/executie', [OperatorController::class, 'raporteazaExecutie'])
            ->name('executie.store');
        Route::post('/receptie', [OperatorController::class, 'inregistreazaReceptie'])
            ->name('receptie.store');
    });
