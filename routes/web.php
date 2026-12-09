<?php

use App\Http\Controllers\AnalysisRuleController;
use App\Http\Controllers\AnalyzeDialogController;
use App\Http\Controllers\DialogController;
use App\Http\Controllers\ToggleAnalysisRuleController;
use App\Models\AnalysisRule;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dialogs')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('dialogs', [DialogController::class, 'index'])->name('dialogs.index');
    Route::get('dialogs/{dialog}', [DialogController::class, 'show'])->name('dialogs.show');
    Route::post('dialogs/{dialog}/analyze', AnalyzeDialogController::class)
        ->middleware('throttle:30,1')
        ->name('dialogs.analyze');

    Route::get('rules', [AnalysisRuleController::class, 'index'])->name('rules.index');
    Route::get('rules/create', [AnalysisRuleController::class, 'create'])->name('rules.create')
        ->can('create', AnalysisRule::class);
    Route::post('rules', [AnalysisRuleController::class, 'store'])->name('rules.store')
        ->can('create', AnalysisRule::class);
    Route::get('rules/{rule}/edit', [AnalysisRuleController::class, 'edit'])->name('rules.edit')
        ->can('update', 'rule');
    Route::put('rules/{rule}', [AnalysisRuleController::class, 'update'])->name('rules.update')
        ->can('update', 'rule');
    Route::patch('rules/{rule}/toggle', ToggleAnalysisRuleController::class)->name('rules.toggle')
        ->can('update', 'rule');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
