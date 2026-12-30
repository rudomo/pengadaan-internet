<?php

use App\Http\Controllers\AdminSsoController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Home'))->name('home');

Route::get('/admin/sso', [AdminSsoController::class, 'redirect'])->name('admin.sso');
Route::get('/admin/sso/callback', [AdminSsoController::class, 'callback'])->name('admin.callback');
