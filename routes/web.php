<?php

use App\Http\Controllers\AdminSsoController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::redirect('/paket', '/paket/paket-1');
Route::get('/paket/{package:slug}', [PageController::class, 'package'])->name('packages.show');
Route::get('/jadwal', [PageController::class, 'timeline'])->name('timeline');

Route::get('/admin/sso', [AdminSsoController::class, 'redirect'])->name('admin.sso');
Route::get('/admin/sso/callback', [AdminSsoController::class, 'callback'])->name('admin.callback');
