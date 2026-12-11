<?php

use Illuminate\Support\Facades\Route;

// Root langsung ke form login (tanpa landing page)
Route::redirect('/', '/login')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::view('profile', 'profile')->name('profile');
});

require __DIR__.'/backend.php';
require __DIR__.'/auth.php';
