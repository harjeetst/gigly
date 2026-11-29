<?php

declare(strict_types=1);

use App\Http\Controllers\FileController;
use App\Http\Controllers\FreelancerController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\StatementExportController;
use App\Livewire\Account\Settings;
use App\Livewire\Jobs\Browse;
use App\Livewire\Jobs\Form as JobForm;
use App\Livewire\Jobs\Mine;
use App\Livewire\Jobs\Show as JobShow;
use App\Livewire\Profile\Edit as ProfileEdit;
use App\Livewire\Wallet\Index as WalletIndex;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

Route::view('/', 'welcome')->name('home');
Route::get('/health', HealthController::class)->name('health');
Route::get('/freelancers/{user}', [FreelancerController::class, 'show'])->name('freelancers.show');

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::livewire('/profile', ProfileEdit::class)->name('profile.edit');
    Route::livewire('/settings', Settings::class)->name('settings');
    Route::livewire('/wallet', WalletIndex::class)->name('wallet.index');
    Route::get('/wallet/export', StatementExportController::class)->name('wallet.export');
    Route::livewire('/my-jobs', Mine::class)->name('jobs.mine');
    Route::livewire('/jobs/create', JobForm::class)->name('jobs.create');
    Route::livewire('/jobs/{job}/edit', JobForm::class)->name('jobs.edit');
    Route::get('/files/{file}', FileController::class)->middleware('signed')->name('files.download');
});

// Declared after the authenticated group so /jobs/create is not read as a slug.
Route::livewire('/jobs', Browse::class)->name('jobs.index');
Route::livewire('/jobs/{job}', JobShow::class)->name('jobs.show');
