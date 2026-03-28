<?php

use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/login', 'livewire.auth.login')->name('login');
    Route::view('/register', 'livewire.auth.register')->name('register');
    Route::view('/forgot-password', 'livewire.auth.forgot-password')->name('password.request');
    Route::view('/reset-password/{token}', 'livewire.auth.reset-password')->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Route::view('/verify-email', 'livewire.auth.verify-email')->name('verification.notice');
    Route::view('/confirm-password', 'livewire.auth.confirm-password')->name('password.confirm');
    Route::post('/logout', [\App\Livewire\Actions\Logout::class, '__invoke'])->name('logout');
});
