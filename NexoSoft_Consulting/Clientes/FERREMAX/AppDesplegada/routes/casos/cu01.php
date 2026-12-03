<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SedeActivaController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::get('/', [DashboardController::class, 'index'])->middleware(['auth', 'active', 'sede'])->name('dashboard');
// SC-002: el administrador puede cambiar de sede sin cerrar sesión.
Route::post('/sede-activa', SedeActivaController::class)->middleware(['auth', 'active', 'sede', 'role:admin'])->name('sede.cambiar');
