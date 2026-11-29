<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AiRecommendationController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiagnosisCaseController;
use App\Http\Controllers\FirstLoginController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LlmSettingController;
use App\Http\Controllers\MailSettingsController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\SecuritySettingsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

// Landing `free` + `single` (Section 4.4). Bahasa Inggris memakai awalan
// `/en` (Section 14.4); Indonesia tanpa awalan.
Route::get('/', [LandingController::class, 'home'])->name('home');
Route::get('/en', [LandingController::class, 'home'])->name('en.home');

// Section 2.5: project `single` → panel di /panel (bukan /dashboard).
Route::get('/panel', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('panel');

// Pengalih bahasa untuk halaman tanpa awalan URL (auth).
Route::get('/locale/{locale}', [LandingController::class, 'updateLocale'])
    ->middleware('throttle:30,1')
    ->name('locale.update');

// Login pertama: wajib ganti password + setujui syarat (Section 12.4).
Route::middleware('auth')->group(function () {
    Route::get('/first-login', [FirstLoginController::class, 'create'])->name('first-login.show');
    Route::post('/first-login', [FirstLoginController::class, 'store'])->name('first-login.store');
});

// Dokumen legal — wajib ada sejak layar persetujuan menautkannya (Section 12.5).
Route::get('/terms', [LandingController::class, 'legal'])->defaults('document', 'terms')->name('terms');
Route::get('/privacy', [LandingController::class, 'legal'])->defaults('document', 'privacy')->name('privacy');
Route::get('/sla', [LandingController::class, 'legal'])->defaults('document', 'sla')->name('sla');
Route::get('/en/terms', [LandingController::class, 'legal'])->defaults('document', 'terms')->name('en.terms');
Route::get('/en/privacy', [LandingController::class, 'legal'])->defaults('document', 'privacy')->name('en.privacy');
Route::get('/en/sla', [LandingController::class, 'legal'])->defaults('document', 'sla')->name('en.sla');

// Terima undangan (token sekali pakai, hash SHA-256, TTL 7 hari).
Route::middleware('throttle:10,1')->group(function () {
    Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('/invitations/{token}', [InvitationController::class, 'store'])->name('invitations.accept');
});

// Manajemen user (hanya superadmin — permission users.manage).
Route::middleware(['auth', 'verified', 'permission:users.manage'])->group(function () {
    Route::get('/panel/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::post('/panel/users/invitations', [UserManagementController::class, 'store'])->name('users.invite');
    Route::get('/panel/users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
    Route::patch('/panel/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::post('/panel/users/{user}/toggle', [UserManagementController::class, 'toggleActive'])->middleware('confirmed')->name('users.toggle');
    Route::post('/panel/users/{user}/resend', [UserManagementController::class, 'resendInvitation'])->middleware('confirmed')->name('users.resend');
    Route::post('/panel/users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->middleware('confirmed')->name('users.reset-password');
    Route::delete('/panel/users/{user}', [UserManagementController::class, 'destroy'])->middleware('confirmed')->name('users.destroy');
});

// Settings global (Fase 3: Integrasi LLM; Fase 4: umum, keamanan, email,
// maintenance, audit log).
Route::middleware(['auth', 'verified', 'permission:settings.manage'])->group(function () {
    Route::get('/panel/settings', [SettingsController::class, 'edit'])->name('settings.general.edit');
    Route::patch('/panel/settings', [SettingsController::class, 'update'])->name('settings.general.update');

    Route::get('/panel/settings/security', [SecuritySettingsController::class, 'edit'])->name('settings.security.edit');
    Route::patch('/panel/settings/security', [SecuritySettingsController::class, 'update'])->name('settings.security.update');

    Route::get('/panel/settings/mail', [MailSettingsController::class, 'edit'])->name('settings.mail.edit');
    Route::patch('/panel/settings/mail', [MailSettingsController::class, 'update'])->name('settings.mail.update');
    Route::post('/panel/settings/mail/test', [MailSettingsController::class, 'test'])->name('settings.mail.test');

    Route::get('/panel/settings/maintenance', [MaintenanceController::class, 'edit'])->name('settings.maintenance.edit');
    Route::patch('/panel/settings/maintenance', [MaintenanceController::class, 'update'])->name('settings.maintenance.update');

    Route::get('/panel/settings/audit-log', [AuditLogController::class, 'index'])->name('settings.audit.index');

    Route::get('/panel/settings/llm', [LlmSettingController::class, 'edit'])->name('settings.llm.edit');
    Route::patch('/panel/settings/llm', [LlmSettingController::class, 'update'])->name('settings.llm.update');
    Route::post('/panel/settings/llm/test', [LlmSettingController::class, 'test'])->name('settings.llm.test');
});

// Panduan pengguna (Section 13.7): halaman penuh, daftar JSON untuk modal,
// dan isi satu topik. Filter permission dijalankan di controller.
Route::middleware(['auth', 'verified', 'throttle:60,1'])->group(function () {
    Route::get('/panel/guides', [GuideController::class, 'index'])->name('guides.index');
    Route::get('/panel/guides/{key}', [GuideController::class, 'show'])->name('guides.show');
});

// Pengaturan akun per pengguna (Fase 4, Section 3.2).
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/panel/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::patch('/panel/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::patch('/panel/account/preferences', [AccountController::class, 'updatePreferences'])->name('account.preferences.update');
    Route::put('/panel/account/password', [AccountController::class, 'updatePassword'])->name('account.password.update');
    Route::post('/panel/account/two-factor', [AccountController::class, 'startTwoFactor'])->name('account.two-factor.start');
    Route::post('/panel/account/two-factor/confirm', [AccountController::class, 'confirmTwoFactor'])->name('account.two-factor.confirm');
    Route::delete('/panel/account/two-factor', [AccountController::class, 'disableTwoFactor'])->middleware('confirmed')->name('account.two-factor.disable');
    Route::delete('/panel/account/sessions', [AccountController::class, 'revokeOtherSessions'])->middleware('confirmed')->name('account.sessions.revoke');
    Route::get('/panel/account/export', [AccountController::class, 'export'])->name('account.export');
});

// Modul diagnosis kasus (Fase 2) — visibilitas: diagnoses.view;
// pengisian: diagnoses.manage; approval: diagnoses.approve (dicek juga
// di policy per object, Section 8).
Route::middleware(['auth', 'verified', 'permission:diagnoses.view'])->group(function () {
    Route::get('/panel/cases', [DiagnosisCaseController::class, 'index'])->name('cases.index');
    Route::get('/panel/cases/create', [DiagnosisCaseController::class, 'create'])
        ->middleware('permission:diagnoses.manage')->name('cases.create');
    Route::post('/panel/cases', [DiagnosisCaseController::class, 'store'])
        ->middleware('permission:diagnoses.manage')->name('cases.store');
    Route::get('/panel/cases/{case}', [DiagnosisCaseController::class, 'show'])->name('cases.show');
    Route::post('/panel/cases/{case}/checklist', [DiagnosisCaseController::class, 'saveChecklist'])
        ->middleware('permission:diagnoses.manage')->name('cases.checklist');
    Route::post('/panel/cases/{case}/photos', [DiagnosisCaseController::class, 'uploadPhotos'])
        ->middleware('permission:diagnoses.manage')->name('cases.photos.upload');
    Route::delete('/panel/cases/{case}/photos/{media}', [DiagnosisCaseController::class, 'destroyPhoto'])
        ->middleware(['permission:diagnoses.manage', 'confirmed'])->name('cases.photos.destroy');

    Route::middleware('permission:diagnoses.manage')->group(function () {
        Route::post('/panel/cases/{case}/recommendations', [RecommendationController::class, 'store'])->name('recommendations.store');

        // Opsi AI (Fase 3): hasil usulan selalu draft.
        Route::post('/panel/cases/{case}/recommendations/ai', [AiRecommendationController::class, 'suggest'])
            ->name('recommendations.ai');
    });

    // {recommendation} wajib milik {case} (scoped binding).
    Route::scopeBindings()->group(function () {
        Route::patch('/panel/cases/{case}/recommendations/{recommendation}', [RecommendationController::class, 'update'])->name('recommendations.update');
        Route::post('/panel/cases/{case}/recommendations/{recommendation}/submit', [RecommendationController::class, 'submit'])->middleware('confirmed')->name('recommendations.submit');
        Route::post('/panel/cases/{case}/recommendations/{recommendation}/approve', [RecommendationController::class, 'approve'])->middleware('confirmed')->name('recommendations.approve');
        Route::post('/panel/cases/{case}/recommendations/{recommendation}/reject', [RecommendationController::class, 'reject'])->middleware('confirmed')->name('recommendations.reject');
        Route::post('/panel/cases/{case}/recommendations/{recommendation}/send', [RecommendationController::class, 'send'])->middleware('confirmed')->name('recommendations.send');
        Route::get('/panel/cases/{case}/recommendations/{recommendation}/pdf', [RecommendationController::class, 'pdf'])->name('recommendations.pdf');
    });
});

Route::middleware('auth')->group(function () {
    // Halaman profil Breeze lama dialihkan ke Pengaturan Akun (Fase 4).
    Route::get('/profile', fn () => redirect()->route('account.edit'))->name('profile.edit');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->middleware('confirmed')->name('profile.destroy');
});

require __DIR__.'/auth.php';
