<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/UserControl', function () {
    return intertia::render('UserControl');
});

Route::get('/api-login', fn () => Inertia::render('ApiLogin'));

Route::get('/spddata', fn () => Inertia::render('SpddataManager'));


require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
