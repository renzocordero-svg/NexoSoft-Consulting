<?php

use App\Http\Controllers\PerfilController;
use App\Http\Controllers\SedeController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::resource('usuarios', UsuarioController::class)->except(['show'])->middleware(['auth', 'active', 'sede', 'role:admin']);
// SC-002: gestión de sedes (baja lógica, igual que usuarios).
Route::resource('sedes', SedeController::class)->except(['show'])->middleware(['auth', 'active', 'sede', 'role:admin']);
Route::get('/perfil', [PerfilController::class, 'edit'])->middleware(['auth', 'active', 'sede'])->name('perfil.edit');
Route::put('/perfil', [PerfilController::class, 'update'])->middleware(['auth', 'active', 'sede'])->name('perfil.update');
