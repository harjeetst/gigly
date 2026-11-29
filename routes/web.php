<?php

declare(strict_types=1);

use App\Http\Controllers\ConversationController;
use App\Http\Controllers\FakeCheckoutController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\FreelancerController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\StatementExportController;
use App\Http\Controllers\WebhookController;
use App\Livewire\Account\Settings;
use App\Livewire\Admin;
use App\Livewire\Contracts\Index as ContractIndex;
use App\Livewire\Contracts\Show as ContractShow;
use App\Livewire\Dashboard;
use App\Livewire\Disputes\Create as DisputeCreate;
use App\Livewire\Disputes\Show as DisputeShow;
use App\Livewire\Jobs\Browse;
use App\Livewire\Jobs\Form as JobForm;
use App\Livewire\Jobs\Mine;
use App\Livewire\Jobs\Show as JobShow;
use App\Livewire\Messaging\Inbox;
use App\Livewire\Notifications\Center as NotificationCenter;
use App\Livewire\Profile\Edit as ProfileEdit;
use App\Livewire\Wallet\Index as WalletIndex;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

// Authenticated by signature, not by session; CSRF is disabled for this path.
Route::post('/webhooks/{gateway}', WebhookController::class)->name('webhooks.gateway');

Route::get('/', HomeController::class)->name('home');
Route::get('/health', HealthController::class)->name('health');
Route::get('/freelancers/{user}', [FreelancerController::class, 'show'])->name('freelancers.show');

Route::middleware('auth')->group(function () {
    Route::livewire('/dashboard', Dashboard::class)->name('dashboard');
    Route::livewire('/profile', ProfileEdit::class)->name('profile.edit');
    Route::livewire('/settings', Settings::class)->name('settings');
    Route::livewire('/wallet', WalletIndex::class)->name('wallet.index');
    Route::livewire('/contracts', ContractIndex::class)->name('contracts.index');
    Route::livewire('/messages', Inbox::class)->name('messages.index');
    Route::livewire('/milestones/{milestone}/dispute', DisputeCreate::class)->name('disputes.create');
    Route::livewire('/disputes/{dispute}', DisputeShow::class)->name('disputes.show');
    Route::post('/jobs/{job}/messages/{freelancer}', ConversationController::class)->name('messages.start');
    Route::livewire('/notifications', NotificationCenter::class)->name('notifications.index');
    Route::get('/fake-checkout/{payment}', [FakeCheckoutController::class, 'show'])->name('fake-checkout.show');
    Route::post('/fake-checkout/{payment}', [FakeCheckoutController::class, 'complete'])->name('fake-checkout.complete');
    Route::livewire('/contracts/{contract}', ContractShow::class)->name('contracts.show');
    Route::get('/wallet/export', StatementExportController::class)->name('wallet.export');
    Route::livewire('/my-jobs', Mine::class)->name('jobs.mine');
    Route::livewire('/jobs/create', JobForm::class)->name('jobs.create');
    Route::livewire('/jobs/{job}/edit', JobForm::class)->name('jobs.edit');
    Route::get('/files/{file}', FileController::class)->middleware('signed')->name('files.download');
});

// Declared after the authenticated group so /jobs/create is not read as a slug.
Route::livewire('/jobs', Browse::class)->name('jobs.index');
Route::livewire('/jobs/{job}', JobShow::class)->name('jobs.show');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::livewire('/', Admin\Dashboard::class)->name('dashboard');
    Route::livewire('/users', Admin\Users::class)->name('users');
    Route::livewire('/kyc', Admin\Kyc::class)->name('kyc');
    Route::livewire('/jobs', Admin\Jobs::class)->name('jobs');
    Route::livewire('/disputes', Admin\Disputes::class)->name('disputes');
    Route::livewire('/payouts', Admin\Payouts::class)->name('payouts');
    Route::livewire('/webhooks', Admin\Webhooks::class)->name('webhooks');
    Route::livewire('/settings', Admin\Settings::class)->name('settings');
    Route::livewire('/audit', Admin\AuditLog::class)->name('audit');
});
