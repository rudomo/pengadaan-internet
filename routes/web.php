<?php

use App\Http\Controllers\AdminSsoController;
use App\Http\Controllers\MagicLinkController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SubmissionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::middleware('page:packages')->group(function () {
    Route::redirect('/paket', '/paket/paket-1');
    Route::get('/paket/{package:slug}', [PageController::class, 'package'])->name('packages.show');
});
Route::get('/jadwal', [PageController::class, 'timeline'])->middleware('page:timeline')->name('timeline');

Route::get('/admin/sso', [AdminSsoController::class, 'redirect'])->name('admin.sso');
Route::get('/admin/sso/callback', [AdminSsoController::class, 'callback'])->name('admin.callback');

Route::middleware('page:login')->group(function () {
    Route::get('/masuk', [MagicLinkController::class, 'create'])->name('login');
    Route::post('/masuk', [MagicLinkController::class, 'send'])->name('login.send');
    Route::get('/masuk/{token}', [MagicLinkController::class, 'confirm'])->name('login.confirm');
    Route::post('/masuk/{token}', [MagicLinkController::class, 'consume'])->name('login.consume');
});
Route::post('/keluar', [MagicLinkController::class, 'logout'])->name('logout');

Route::get('/market-sounding', [SubmissionController::class, 'create'])->middleware(['page:market_sounding', 'auth:participant'])->name('submissions.create');
Route::post('/market-sounding', [SubmissionController::class, 'store'])->middleware(['page:market_sounding', 'auth:participant', 'throttle:20,60'])->name('submissions.store');
Route::get('/market-sounding/{submission}/file', [SubmissionController::class, 'file'])->middleware('auth:participant,admin')->name('submissions.file');
