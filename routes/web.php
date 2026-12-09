<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConfirmFactsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EditorController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PublicSiteController;
use App\Http\Controllers\PublishController;
use App\Http\Controllers\WizardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');

// Public published business sites
Route::get('/s/{slug}', [PublicSiteController::class, 'show'])->name('public.site');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Wizard
    Route::get('/businesses/new', [WizardController::class, 'create'])->name('wizard.create');
    Route::post('/businesses', [WizardController::class, 'store'])
        ->middleware('throttle:fetch')
        ->name('wizard.store');

    Route::get('/businesses/{business}/candidates', [WizardController::class, 'candidates'])->name('wizard.candidates');
    Route::post('/businesses/{business}/candidates', [WizardController::class, 'selectCandidate'])->name('wizard.candidates.select');

    Route::get('/businesses/{business}/progress', [WizardController::class, 'progress'])->name('wizard.progress');
    Route::get('/businesses/{business}/progress/status', [WizardController::class, 'progressStatus'])->name('wizard.progress.status');
    Route::post('/businesses/{business}/retry-gather', [WizardController::class, 'retryGather'])
        ->middleware('throttle:fetch')
        ->name('wizard.retry');

    // Fact confirmation & conflict resolution
    Route::get('/businesses/{business}/confirm', [ConfirmFactsController::class, 'show'])->name('wizard.confirm');
    Route::post('/businesses/{business}/sources/{source}/paste', [ConfirmFactsController::class, 'pasteBlockedSource'])
        ->middleware('throttle:ai')
        ->name('wizard.confirm.paste');
    Route::post('/businesses/{business}/confirm', [ConfirmFactsController::class, 'confirmAndGenerate'])
        ->middleware('throttle:ai')
        ->name('wizard.confirm.submit');

    // Split-view editor
    Route::get('/businesses/{business}/editor', [EditorController::class, 'show'])->name('editor.show');
    Route::get('/businesses/{business}/editor/status', [EditorController::class, 'status'])->name('editor.status');
    Route::get('/businesses/{business}/preview', [EditorController::class, 'preview'])->name('editor.preview');
    Route::post('/businesses/{business}/theme', [EditorController::class, 'updateTheme'])->name('editor.theme');
    Route::patch('/businesses/{business}/sections/{section}', [EditorController::class, 'updateSection'])->name('editor.sections.update');
    Route::post('/businesses/{business}/sections/reorder', [EditorController::class, 'reorderSections'])->name('editor.sections.reorder');
    Route::post('/businesses/{business}/sections/{section}/regenerate', [EditorController::class, 'regenerateSection'])
        ->middleware('throttle:ai')
        ->name('editor.sections.regenerate');
    Route::post('/businesses/{business}/sections/{section}/undo', [EditorController::class, 'undoSection'])->name('editor.sections.undo');
    Route::post('/businesses/{business}/retry-generation', [EditorController::class, 'retryGeneration'])
        ->middleware('throttle:ai')
        ->name('editor.retry');

    // Facts & Media inside editor
    Route::patch('/businesses/{business}/facts/{fact}', [EditorController::class, 'updateFact'])->name('editor.facts.update');
    Route::post('/businesses/{business}/media', [EditorController::class, 'uploadMedia'])->name('editor.media.upload');
    Route::patch('/businesses/{business}/media/{media}', [EditorController::class, 'updateMedia'])->name('editor.media.update');
    Route::delete('/businesses/{business}/media/{media}', [EditorController::class, 'deleteMedia'])->name('editor.media.delete');

    // Publish / Unpublish
    Route::post('/businesses/{business}/publish', [PublishController::class, 'publish'])->name('editor.publish');
    Route::post('/businesses/{business}/unpublish', [PublishController::class, 'unpublish'])->name('editor.unpublish');
});
