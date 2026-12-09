<?php

use App\Http\Controllers\Admin\CandidateController;
use App\Http\Controllers\Admin\ClassroomController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ElectionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SchoolSettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VoterController;
use App\Http\Controllers\Voting\BallotController;
use App\Http\Controllers\Voting\VoterLoginController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Public Voting Booth (Bilik Suara Siswa)
Route::get('/', [VoterLoginController::class, 'showLogin'])->name('voting.login');
Route::post('/voting/login', [VoterLoginController::class, 'login'])
    ->middleware('throttle:voter-login')
    ->name('voting.authenticate');
Route::post('/voting/logout', [VoterLoginController::class, 'logout'])->name('voting.logout');
Route::get('/voting/terima-kasih', [BallotController::class, 'thankYou'])->name('voting.thank-you');

Route::middleware('voter.auth')->group(function (): void {
    Route::get('/voting/bilik-suara', [BallotController::class, 'index'])->name('voting.ballot');
    Route::post('/voting/pilih', [BallotController::class, 'vote'])->name('voting.cast');
});

// Staff Authentication (Admin & Panitia only — public registration disabled)
Auth::routes([
    'register' => false,
    'reset' => false,
    'verify' => false,
]);

Route::redirect('/home', '/admin/dashboard')->name('home');

// AdminLTE Panel (Admin & Panitia)
Route::middleware(['auth', 'can:staff-access'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->name('dashboard.stats');

        // School Profile Settings
        Route::get('/school-settings', [SchoolSettingController::class, 'edit'])->name('school-settings.edit');
        Route::put('/school-settings', [SchoolSettingController::class, 'update'])->name('school-settings.update');

        // Elections & Lifecycle
        Route::delete('/elections/bulk-destroy', [ElectionController::class, 'bulkDestroy'])
            ->name('elections.bulk-destroy');
        Route::patch('/elections/{election}/status', [ElectionController::class, 'updateStatus'])
            ->name('elections.status');
        Route::post('/elections/{election}/reset-votes', [ElectionController::class, 'resetVotes'])
            ->name('elections.reset-votes');
        Route::resource('elections', ElectionController::class)->except(['show']);

        // Dynamic Classrooms
        Route::delete('/classrooms/bulk-destroy', [ClassroomController::class, 'bulkDestroy'])
            ->name('classrooms.bulk-destroy');
        Route::resource('classrooms', ClassroomController::class)->except(['show']);

        // Candidates / Paslon
        Route::resource('candidates', CandidateController::class)->except(['show']);

        // DPT & Token Management
        Route::delete('/voters/bulk-destroy', [VoterController::class, 'bulkDestroy'])->name('voters.bulk-destroy');
        Route::post('/voters/bulk-reset-tokens', [VoterController::class, 'bulkResetTokens'])->name('voters.bulk-reset-tokens');
        Route::post('/voters/import', [VoterController::class, 'import'])->name('voters.import');
        Route::get('/voters/template', [VoterController::class, 'downloadTemplate'])->name('voters.template');
        Route::post('/voters/generate-tokens', [VoterController::class, 'generateTokens'])->name('voters.generate-tokens');
        Route::get('/voters/print-cards', [VoterController::class, 'printCards'])->name('voters.print-cards');
        Route::post('/voters/{voter}/reset-token', [VoterController::class, 'resetToken'])->name('voters.reset-token');
        Route::resource('voters', VoterController::class)->except(['show']);

        // Official PDF Reports (Berita Acara)
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/{election}/berita-acara', [ReportController::class, 'downloadBeritaAcara'])
            ->name('reports.berita-acara');

        // Staff Users (Admin & Panitia)
        Route::delete('/users/bulk-destroy', [UserController::class, 'bulkDestroy'])->name('users.bulk-destroy');
        Route::resource('users', UserController::class)->except(['show']);
    });
