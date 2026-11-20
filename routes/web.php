<?php

use App\Http\Controllers\BitacoraController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('panel');
});

// Inicio de sesion (sin registro publico)
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'index'])->name('login');
    Route::post('login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::post('logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Todos los roles
Route::middleware(['auth', 'rol'])->group(function () {
    Route::get('panel', [PanelController::class, 'index'])->name('panel');
});

// Solo administrador
Route::middleware(['auth', 'rol:admin'])->group(function () {
    Route::resource('usuarios', UsuarioController::class)
        ->except(['show', 'destroy']);

    Route::patch('usuarios/{usuario}/estado', [UsuarioController::class, 'estado'])
        ->name('usuarios.estado');

    Route::get('bitacora', [BitacoraController::class, 'index'])->name('bitacora.index');
});
