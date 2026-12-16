<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\IndexController;
use App\Http\Controllers\ComputadorController;
use App\Http\Controllers\Admin\LoginController;

Route::get('/', [IndexController::class, 'index'])->name('home');

// Computadores ativos do patrimônio (público)
Route::get('/computadores', [ComputadorController::class, 'resumoContagem'])->name('computadores.resumo');
Route::redirect('/computadores/resumo', '/computadores');
Route::get('/computadores/pessoas', [ComputadorController::class, 'porPessoa'])->name('computadores.pessoas');
Route::get('/computadores/setores', [ComputadorController::class, 'porSetor'])->name('computadores.setores');
Route::get('/computadores/lista', [ComputadorController::class, 'lista'])->name('computadores.lista');
Route::get('/computadores/lista/dominio', [ComputadorController::class, 'dominio'])->name('computadores.lista.dominio');
Route::get('/computadores/logins', [ComputadorController::class, 'loginsDeOutros'])->name('computadores.logins');
// A antiga aba de contas genéricas virou um filtro da aba de logins
Route::get('/computadores/contas-genericas', fn () => redirect()->route('computadores.logins', request()->query() + ['acesso' => ['generica']]));
Route::get('/computadores/sem-computador', [ComputadorController::class, 'semComputador'])->name('computadores.sem-computador');

// Só admin
Route::middleware(['auth', 'can:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/logins', [LoginController::class, 'index'])->name('logins.index');
    Route::get('/logins/{codpes}', [LoginController::class, 'show'])->whereNumber('codpes')->name('logins.show');
    Route::get('/logins/{codpes}/excel', [LoginController::class, 'exportar'])->whereNumber('codpes')->name('logins.exportar');
});
