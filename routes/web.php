<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Hrd\ApplicationReviewController;
use App\Http\Controllers\Hrd\DashboardController;
use App\Http\Controllers\Hrd\SelectionCriteriaController;
use App\Http\Controllers\Hrd\VacancyManagementController;
use App\Http\Controllers\HrdTwoFactorController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\VacancyController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('portal:applicant')->group(function () {
    Route::get('/', [VacancyController::class, 'index'])->name('vacancies.index');
    Route::get('/lowongan/{vacancy:slug}', [VacancyController::class, 'show'])->name('vacancies.show');
    Route::view('/kebijakan-privasi', 'privacy')->name('privacy');

    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
        Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.store');
        Route::get('/lupa-kata-sandi', [PasswordResetController::class, 'requestForm'])->name('password.request');
        Route::post('/lupa-kata-sandi', [PasswordResetController::class, 'sendLink'])->middleware('throttle:3,1')->name('password.email');
        Route::get('/atur-ulang-kata-sandi/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
        Route::post('/atur-ulang-kata-sandi', [PasswordResetController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
    });

    Route::middleware(['auth', 'role:applicant'])->group(function () {
        Route::get('/email/verifikasi', [AuthController::class, 'verificationNotice'])->name('verification.notice');
        Route::post('/email/verifikasi', [AuthController::class, 'verifyEmailCode'])->middleware('throttle:10,1')->name('verification.verify');
        Route::post('/email/verifikasi-ulang', [AuthController::class, 'resendVerificationEmail'])->middleware('throttle:3,1')->name('verification.send');
        Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
        Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profil/kata-sandi', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('profile.password');
    });

    Route::middleware(['auth', 'role:applicant', 'verified'])->group(function () {
        Route::post('/lowongan/{vacancy:slug}/lamar', [ApplicationController::class, 'store'])->middleware('throttle:5,1')->name('applications.store');
        Route::get('/lamaran', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/lamaran/{jobApplication}', [ApplicationController::class, 'show'])->name('applications.show');
        Route::get('/lamaran/{jobApplication}/cv', [ApplicationController::class, 'downloadResume'])->name('applications.resume');
        Route::post('/lamaran/{jobApplication}/analisis', [ApplicationController::class, 'startAnalysis'])->middleware('throttle:3,1')->name('applications.analyze');
    });
});

Route::prefix('hrd')->name('hrd.')->middleware('portal:hrd')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'hrdLoginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'hrdLogin'])->middleware('throttle:6,1')->name('login.store');
        Route::get('/login/verifikasi', [HrdTwoFactorController::class, 'show'])->name('two-factor');
        Route::post('/login/verifikasi', [HrdTwoFactorController::class, 'verify'])->middleware('throttle:10,1')->name('two-factor.verify');
        Route::post('/login/verifikasi/kirim-ulang', [HrdTwoFactorController::class, 'resend'])->middleware('throttle:3,1')->name('two-factor.resend');
    });

    Route::middleware(['auth', 'role:hrd'])->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('/lowongan', [VacancyManagementController::class, 'index'])->name('vacancies.index');
        Route::get('/lowongan/buat', [VacancyManagementController::class, 'create'])->name('vacancies.create');
        Route::post('/lowongan', [VacancyManagementController::class, 'store'])->name('vacancies.store');
        Route::get('/lowongan/{vacancy}/ubah', [VacancyManagementController::class, 'edit'])->name('vacancies.edit');
        Route::put('/lowongan/{vacancy}', [VacancyManagementController::class, 'update'])->name('vacancies.update');
        Route::put('/lowongan/{vacancy}/tutup', [VacancyManagementController::class, 'close'])->name('vacancies.close');
        Route::delete('/lowongan/{vacancy}', [VacancyManagementController::class, 'destroy'])->name('vacancies.destroy');
        Route::get('/lamaran', [ApplicationReviewController::class, 'index'])->name('applications.index');
        Route::get('/lamaran/{jobApplication}', [ApplicationReviewController::class, 'show'])->name('applications.show');
        Route::get('/lamaran/{jobApplication}/cv', [ApplicationReviewController::class, 'downloadResume'])->name('applications.resume');
        Route::put('/lamaran/{jobApplication}/status', [ApplicationReviewController::class, 'updateStatus'])->name('applications.status');
        Route::put('/lamaran/{jobApplication}/catatan', [ApplicationReviewController::class, 'updateNote'])->name('applications.note');
        Route::post('/lamaran/status-massal', [ApplicationReviewController::class, 'bulkStatus'])->name('applications.bulk-status');
        Route::post('/lamaran/{jobApplication}/analisis', [ApplicationReviewController::class, 'analyze'])->name('applications.analyze');
        Route::post('/lamaran/analisis-batch', [ApplicationReviewController::class, 'batchAnalyze'])->name('applications.analyze-batch');
        Route::post('/lamaran/analisis-semua', [ApplicationReviewController::class, 'analyzePending'])->name('applications.analyze-pending');
        Route::get('/kriteria-seleksi', [SelectionCriteriaController::class, 'index'])->name('selection.index');
        Route::put('/kriteria-seleksi/kategori-skor', [SelectionCriteriaController::class, 'updateCategories'])->name('selection.categories');
    });
});
