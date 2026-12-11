<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\IndexController;
use App\Http\Controllers\ComputadorController;

Route::get('/', [IndexController::class, 'index'])->name('home');

// Computadores ativos do patrimônio (público)
Route::get('/computadores', [ComputadorController::class, 'porPessoa'])->name('computadores.index');
Route::get('/computadores/lista', [ComputadorController::class, 'lista'])->name('computadores.lista');
Route::get('/computadores/sem-computador', [ComputadorController::class, 'semComputador'])->name('computadores.sem-computador');
