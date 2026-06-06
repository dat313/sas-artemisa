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

    // Detalle de sucursal: ficha + gestión de espacios y su personal.
    Route::livewire('sucursales/{sucursal}', 'pages::sucursales.show')
        ->middleware('can:view,sucursal')
        ->withTrashed()
        ->name('sucursales.show');

    // Módulo: Inventario clínico.
    Route::middleware('can:viewAny,App\Models\InventoryProduct')->group(function () {
        Route::livewire('inventario', 'pages::inventario.index')->name('inventario.index');
        Route::livewire('inventario/movimientos', 'pages::inventario.movimientos')->name('inventario.movimientos');
        Route::livewire('inventario/alertas', 'pages::inventario.alertas')->name('inventario.alertas');
    });
    Route::livewire('inventario/categorias', 'pages::inventario.categorias')
        ->middleware('can:viewAny,App\Models\InventoryCategory')->name('inventario.categorias');
    Route::livewire('inventario/proveedores', 'pages::inventario.proveedores')
        ->middleware('can:viewAny,App\Models\InventorySupplier')->name('inventario.proveedores');

    // Módulo: Reservas de espacios.
    Route::livewire('reservas', 'pages::reservas.index')
        ->middleware('can:viewAny,App\Models\Reservation')->name('reservas.index');
    Route::livewire('reservas/tipos', 'pages::reservas.tipos')
        ->middleware('can:viewAny,App\Models\SpaceType')->name('reservas.tipos');
    Route::livewire('reservas/bloqueos', 'pages::reservas.bloqueos')
        ->middleware('can:viewAny,App\Models\SpaceBlock')->name('reservas.bloqueos');

    // Módulo: Servicios.
    Route::livewire('servicios', 'pages::servicios.index')
        ->middleware('can:viewAny,App\Models\Service')->name('servicios.index');

    // Módulo: Instrumental.
    Route::livewire('instrumental', 'pages::instrumental.index')
        ->middleware('can:viewAny,App\Models\Instrument')->name('instrumental.index');
    Route::livewire('instrumental/categorias', 'pages::instrumental.categorias')
        ->middleware('can:viewAny,App\Models\InstrumentCategory')->name('instrumental.categorias');

    // Módulo: Limpieza y esterilización.
    Route::livewire('limpieza', 'pages::limpieza.index')
        ->middleware('can:viewAny,App\Models\CleaningCard')->name('limpieza.index');
    Route::livewire('limpieza/{cleaning_card}', 'pages::limpieza.show')
        ->middleware('can:view,cleaning_card')->name('limpieza.show');
});

require __DIR__.'/settings.php';
