<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    // Módulo: Usuarios (protegido por la política UserPolicy::viewAny).
    Route::livewire('usuarios', 'pages::usuarios.index')
        ->middleware('can:viewAny,App\Models\User')
        ->name('usuarios.index');

    // Módulo: Empresas (protegido por la política CompanyPolicy::viewAny).
    Route::livewire('empresas', 'pages::empresas.index')
        ->middleware('can:viewAny,App\Models\Company')
        ->name('empresas.index');

    // Detalle de empresa: ficha + gestión de sus usuarios.
    // withTrashed() permite abrir también empresas desactivadas.
    Route::livewire('empresas/{company}', 'pages::empresas.show')
        ->middleware('can:view,company')
        ->withTrashed()
        ->name('empresas.show');

    // Módulo: Sucursales (protegido por la política SucursalPolicy::viewAny).
    Route::livewire('sucursales', 'pages::sucursales.index')
        ->middleware('can:viewAny,App\Models\Sucursal')
        ->name('sucursales.index');
});

require __DIR__.'/settings.php';
