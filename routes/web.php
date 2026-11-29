<?php

use App\Http\Controllers\AiRecommendationController;
use App\Http\Controllers\DiagnosisCaseController;
use App\Http\Controllers\FirstLoginController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LlmSettingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecommendationController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Section 2.5: project `single` → panel di /panel (bukan /dashboard).
Route::get('/panel', function () {
    return view('panel');
})->middleware(['auth', 'verified'])->name('panel');

// Login pertama: wajib ganti password + setujui syarat (Section 12.4).
Route::middleware('auth')->group(function () {
    Route::get('/first-login', [FirstLoginController::class, 'create'])->name('first-login.show');
    Route::post('/first-login', [FirstLoginController::class, 'store'])->name('first-login.store');
});

// Dokumen legal — wajib ada sejak layar persetujuan menautkannya (Section 12.5).
Route::get('/terms', fn () => view('legal.terms'))->name('terms');
Route::get('/privacy', fn () => view('legal.privacy'))->name('privacy');
Route::get('/sla', fn () => view('legal.sla'))->name('sla');

// Terima undangan (token sekali pakai, hash SHA-256, TTL 7 hari).
Route::middleware('throttle:10,1')->group(function () {
    Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
    Route::post('/invitations/{token}', [InvitationController::class, 'store'])->name('invitations.accept');
});

// Manajemen user (hanya superadmin — permission users.manage).
Route::middleware(['auth', 'verified', 'permission:users.manage'])->group(function () {
    Route::get('/panel/users', [UserManagementController::class, 'index'])->name('users.index');
    Route::post('/panel/users/invitations', [UserManagementController::class, 'store'])->name('users.invite');
});

// Settings global (Fase 3 hanya Integrasi LLM; settings lain di Fase 4).
Route::middleware(['auth', 'verified', 'permission:settings.manage'])->group(function () {
    Route::get('/panel/settings/llm', [LlmSettingController::class, 'edit'])->name('settings.llm.edit');
    Route::patch('/panel/settings/llm', [LlmSettingController::class, 'update'])->name('settings.llm.update');
    Route::post('/panel/settings/llm/test', [LlmSettingController::class, 'test'])->name('settings.llm.test');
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
        ->middleware('permission:diagnoses.manage')->name('cases.photos.destroy');

    Route::middleware('permission:diagnoses.manage')->group(function () {
        Route::post('/panel/cases/{case}/recommendations', [RecommendationController::class, 'store'])->name('recommendations.store');

        // Opsi AI (Fase 3): hasil usulan selalu draft.
        Route::post('/panel/cases/{case}/recommendations/ai', [AiRecommendationController::class, 'suggest'])
            ->name('recommendations.ai');
    });

    // {recommendation} wajib milik {case} (scoped binding).
    Route::scopeBindings()->group(function () {
        Route::patch('/panel/cases/{case}/recommendations/{recommendation}', [RecommendationController::class, 'update'])->name('recommendations.update');
        Route::post('/panel/cases/{case}/recommendations/{recommendation}/submit', [RecommendationController::class, 'submit'])->name('recommendations.submit');
        Route::post('/panel/cases/{case}/recommendations/{recommendation}/approve', [RecommendationController::class, 'approve'])->name('recommendations.approve');
        Route::post('/panel/cases/{case}/recommendations/{recommendation}/reject', [RecommendationController::class, 'reject'])->name('recommendations.reject');
        Route::post('/panel/cases/{case}/recommendations/{recommendation}/send', [RecommendationController::class, 'send'])->name('recommendations.send');
        Route::get('/panel/cases/{case}/recommendations/{recommendation}/pdf', [RecommendationController::class, 'pdf'])->name('recommendations.pdf');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
