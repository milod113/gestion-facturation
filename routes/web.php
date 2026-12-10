<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AlertesSettingsController;
use App\Http\Controllers\Admin\ExcelSettingsController;
use App\Http\Controllers\Admin\PdfSettingsController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BordereauController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FactureCircuitController;
use App\Http\Controllers\FactureController;
use App\Http\Controllers\FactureDocumentController;
use App\Http\Controllers\FournisseurController;
use App\Http\Controllers\GlobalSearchController;
use App\Http\Controllers\MarcheController;
use App\Http\Controllers\PieceJointeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QualiteController;
use App\Http\Controllers\RapportController;
use App\Http\Controllers\RappelController;
use App\Http\Controllers\ReferentielController;
use App\Http\Controllers\RetardController;
use App\Http\Controllers\ServiceFaitController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified', 'permission:dashboard.view'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/recherche', GlobalSearchController::class)->name('search');
    Route::get('/aide', fn () => Inertia::render('Help/Index'))->name('help');

    Route::get('/rappels', [RappelController::class, 'index'])->name('rappels.index');
    Route::get('/rappels/cloche', [RappelController::class, 'cloche'])->name('rappels.cloche');
    Route::get('/rappels/utilisateurs', [RappelController::class, 'utilisateurs'])->name('rappels.utilisateurs');
    Route::post('/rappels', [RappelController::class, 'store'])->name('rappels.store');
    Route::put('/rappels/{rappel}', [RappelController::class, 'update'])->name('rappels.update');
    Route::patch('/rappels/{rappel}/terminer', [RappelController::class, 'terminer'])->name('rappels.terminer');
    Route::patch('/rappels/{rappel}/reporter', [RappelController::class, 'reporter'])->name('rappels.reporter');
    Route::delete('/rappels/{rappel}', [RappelController::class, 'destroy'])->name('rappels.destroy');

    // Factures : exports et etat imprime avant la ressource, pour ne pas etre pris pour /factures/{facture}.
    Route::get('/factures/export', [FactureDocumentController::class, 'export'])->middleware('permission:factures.view')->name('factures.export');
    Route::get('/factures/doublons', [FactureController::class, 'doublons'])->middleware('permission:factures.view')->name('factures.doublons');
    Route::get('/factures/saisie-assistee', [FactureController::class, 'saisieAssistee'])->middleware('permission:factures.view')->name('factures.saisie-assistee');
    Route::get('/factures/etat', [FactureDocumentController::class, 'etat'])->middleware('permission:factures.view')->name('factures.etat');
    Route::resource('factures', FactureController::class)
        ->middleware('permission:factures.view')
        ->middlewareFor(['create', 'store'], 'permission:factures.create')
        ->middlewareFor(['edit', 'update'], 'permission:factures.update')
        ->middlewareFor('destroy', 'permission:factures.delete');
    Route::post('/factures/{facture}/circuit', FactureCircuitController::class)->middleware('permission:factures.view')->name('factures.circuit');
    Route::get('/factures/{facture}/fiche-engagement', [FactureDocumentController::class, 'ficheEngagement'])->middleware('permission:factures.view')->name('factures.fiche-engagement');
    Route::post('/factures/{facture}/service-fait', [ServiceFaitController::class, 'store'])->middleware('permission:factures.attester')->name('factures.service-fait.store');
    Route::delete('/factures/{facture}/service-fait', [ServiceFaitController::class, 'destroy'])->middleware('permission:factures.attester')->name('factures.service-fait.destroy');
    Route::get('/factures/{facture}/attestation-service-fait', [ServiceFaitController::class, 'pdf'])->middleware('permission:factures.view')->name('factures.service-fait.pdf');
    Route::post('/factures/{facture}/pieces', [PieceJointeController::class, 'store'])->middleware('permission:factures.update')->name('factures.pieces.store');
    Route::get('/pieces/{piece}', [PieceJointeController::class, 'show'])->middleware('permission:factures.view')->name('pieces.show');
    Route::delete('/pieces/{piece}', [PieceJointeController::class, 'destroy'])->middleware('permission:factures.update')->name('pieces.destroy');

    Route::get('/fournisseurs/recherche', [FournisseurController::class, 'search'])->middleware('permission:factures.view')->name('fournisseurs.search');
    Route::post('/fournisseurs/rapide', [FournisseurController::class, 'storeQuick'])->middleware('permission:fournisseurs.create')->name('fournisseurs.quick');
    Route::get('/fournisseurs/{fournisseur}/releve', [FactureDocumentController::class, 'releve'])->middleware('permission:fournisseurs.view')->name('fournisseurs.releve');
    Route::resource('fournisseurs', FournisseurController::class)
        ->middleware('permission:fournisseurs.view')
        ->middlewareFor(['create', 'store'], 'permission:fournisseurs.create')
        ->middlewareFor(['edit', 'update'], 'permission:fournisseurs.update')
        ->middlewareFor('destroy', 'permission:fournisseurs.delete');

    Route::resource('marches', MarcheController::class)
        ->parameters(['marches' => 'marche'])
        ->middleware('permission:marches.view')
        ->middlewareFor(['create', 'store'], 'permission:marches.create')
        ->middlewareFor(['edit', 'update'], 'permission:marches.update')
        ->middlewareFor('destroy', 'permission:marches.delete');

    Route::get('/bordereaux', [BordereauController::class, 'index'])->middleware('permission:bordereaux.view')->name('bordereaux.index');
    Route::get('/bordereaux/create', [BordereauController::class, 'create'])->middleware('permission:bordereaux.create')->name('bordereaux.create');
    Route::post('/bordereaux', [BordereauController::class, 'store'])->middleware('permission:bordereaux.create')->name('bordereaux.store');
    Route::get('/bordereaux/{bordereau}', [BordereauController::class, 'show'])->middleware('permission:bordereaux.view')->name('bordereaux.show');
    Route::get('/bordereaux/{bordereau}/pdf', [BordereauController::class, 'pdf'])->middleware('permission:bordereaux.view')->name('bordereaux.pdf');

    Route::get('/budget', [BudgetController::class, 'index'])->middleware('permission:budget.view')->name('budget.index');
    Route::post('/budget/credits', [BudgetController::class, 'storeCredit'])->middleware('permission:budget.manage')->name('budget.credits.store');
    Route::put('/budget/credits/{credit}', [BudgetController::class, 'updateCredit'])->middleware('permission:budget.manage')->name('budget.credits.update');
    Route::delete('/budget/credits/{credit}', [BudgetController::class, 'destroyCredit'])->middleware('permission:budget.manage')->name('budget.credits.destroy');
    Route::post('/budget/exercices', [BudgetController::class, 'storeExercice'])->middleware('permission:budget.manage')->name('budget.exercices.store');
    Route::patch('/budget/exercices/{exercice}/statut', [BudgetController::class, 'toggleExercice'])->middleware('permission:budget.manage')->name('budget.exercices.statut');

    Route::get('/referentiels', [ReferentielController::class, 'index'])->middleware('permission:referentiels.manage')->name('referentiels.index');
    Route::post('/referentiels/{type}', [ReferentielController::class, 'store'])->middleware('permission:referentiels.manage')->whereIn('type', ['services', 'imputations'])->name('referentiels.store');
    Route::put('/referentiels/{type}/{id}', [ReferentielController::class, 'update'])->middleware('permission:referentiels.manage')->whereIn('type', ['services', 'imputations'])->name('referentiels.update');
    Route::delete('/referentiels/{type}/{id}', [ReferentielController::class, 'destroy'])->middleware('permission:referentiels.manage')->whereIn('type', ['services', 'imputations'])->name('referentiels.destroy');

    Route::get('/retards', RetardController::class)->middleware('permission:factures.view')->name('retards.index');
    Route::get('/qualite', QualiteController::class)->middleware('permission:factures.view')->name('qualite.index');

    Route::get('/rapports', [RapportController::class, 'index'])->middleware('permission:factures.view')->name('rapports.index');
    Route::get('/rapports/credits', [RapportController::class, 'credits'])->middleware('permission:budget.view')->name('rapports.credits');
    Route::get('/rapports/mandats', [RapportController::class, 'mandats'])->middleware('permission:factures.view')->name('rapports.mandats');
    Route::get('/rapports/dettes', [RapportController::class, 'dettes'])->middleware('permission:factures.view')->name('rapports.dettes');

    Route::match(['get', 'post'], '/backups/database', [BackupController::class, 'download'])->middleware('permission:backups.run')->name('backups.database');

    Route::prefix('admin')->name('admin.')->middleware('role:Administrateur')->group(function () {
        Route::resource('users', AdminUserController::class)->except('show');
        Route::patch('/users/{user}/status', [AdminUserController::class, 'toggleStatus'])->name('users.status');
        Route::get('/journal', [ActivityLogController::class, 'index'])->name('journal.index');

        Route::get('/parametres/pdf', [PdfSettingsController::class, 'edit'])->name('settings.pdf');
        Route::put('/parametres/pdf', [PdfSettingsController::class, 'update'])->name('settings.pdf.update');
        Route::post('/parametres/pdf/reinitialiser', [PdfSettingsController::class, 'reset'])->name('settings.pdf.reset');
        Route::post('/parametres/pdf/apercu', [PdfSettingsController::class, 'preview'])->name('settings.pdf.preview');
        Route::post('/parametres/pdf/logo', [PdfSettingsController::class, 'uploadLogo'])->name('settings.pdf.logo');
        Route::delete('/parametres/pdf/logo', [PdfSettingsController::class, 'deleteLogo'])->name('settings.pdf.logo.delete');

        Route::get('/parametres/sauvegarde', fn () => Inertia::render('Admin/Settings/Backup', [
            'backup' => \App\Services\DatabaseBackup::fromConfig()->status(),
            'heure' => config('backup.time'),
        ]))->name('settings.backup');

        Route::get('/parametres/alertes', [AlertesSettingsController::class, 'edit'])->name('settings.alertes');
        Route::put('/parametres/alertes', [AlertesSettingsController::class, 'update'])->name('settings.alertes.update');
        Route::post('/parametres/alertes/test', [AlertesSettingsController::class, 'test'])->name('settings.alertes.test');

        Route::get('/parametres/excel', [ExcelSettingsController::class, 'edit'])->name('settings.excel');
        Route::put('/parametres/excel', [ExcelSettingsController::class, 'update'])->name('settings.excel.update');
        Route::post('/parametres/excel/reinitialiser', [ExcelSettingsController::class, 'reset'])->name('settings.excel.reset');
        Route::post('/parametres/excel/apercu', [ExcelSettingsController::class, 'preview'])->name('settings.excel.preview');
        Route::post('/parametres/excel/exemple', [ExcelSettingsController::class, 'sample'])->name('settings.excel.sample');
    });
});

require __DIR__.'/auth.php';
