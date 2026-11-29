<?php

declare(strict_types=1);

use App\Http\Controllers\FileController;
use App\Http\Controllers\FreelancerController;
use App\Http\Controllers\HealthController;
use App\Livewire\Account\Settings;
use App\Livewire\Profile\Edit as ProfileEdit;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

Route::view('/', 'welcome')->name('home');
Route::get('/health', HealthController::class)->name('health');
Route::get('/freelancers/{user}', [FreelancerController::class, 'show'])->name('freelancers.show');

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::livewire('/profile', ProfileEdit::class)->name('profile.edit');
    Route::livewire('/settings', Settings::class)->name('settings');
    Route::get('/files/{file}', FileController::class)->middleware('signed')->name('files.download');
});
