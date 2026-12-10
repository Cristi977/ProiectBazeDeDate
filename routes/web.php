<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:Administrator'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', fn () => view('dashboard', ['roleName' => 'Administrator']))
            ->name('dashboard');
    });

Route::middleware(['auth', 'role:Inginer_Productie'])
    ->prefix('inginer')
    ->name('inginer.')
    ->group(function () {
        Route::get('/', fn () => view('dashboard', ['roleName' => 'Inginer_Productie']))
            ->name('dashboard');
    });

Route::middleware(['auth', 'role:Manager_Comenzi'])
    ->prefix('manager')
    ->name('manager.')
    ->group(function () {
        Route::get('/', fn () => view('dashboard', ['roleName' => 'Manager_Comenzi']))
            ->name('dashboard');
    });

Route::middleware(['auth', 'role:Operator_Productie'])
    ->prefix('operator')
    ->name('operator.')
    ->group(function () {
        Route::get('/', fn () => view('dashboard', ['roleName' => 'Operator_Productie']))
            ->name('dashboard');
    });
