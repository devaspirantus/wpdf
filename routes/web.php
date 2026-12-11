<?php

use App\Http\Controllers\CasePdfController;
use App\Http\Controllers\DocumentImageController;
use App\Http\Controllers\ProfileController;
use App\Livewire\Admin\EvaluationTemplates as AdminEvaluationTemplates;
use App\Livewire\Admin\Users as AdminUsers;
use App\Livewire\CaseSearch;
<<<<<<< HEAD
use App\Livewire\Dashboard;
use App\Livewire\PracticalStation;
use App\Livewire\Reception;
use App\Livewire\Reception\WorkerCases;
=======
use App\Livewire\PracticalStation;
>>>>>>> origin/master
use App\Livewire\ReviewStation;
use App\Livewire\TheoryStation;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

<<<<<<< HEAD
Route::get('/dashboard', Dashboard::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/reception', Reception::class)
        ->middleware('station:reception')
        ->name('reception');
    Route::get('/reception/cases', WorkerCases::class)
        ->middleware('station:reception')
        ->name('reception.cases');
=======
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
>>>>>>> origin/master
    Route::get('/search', CaseSearch::class)
        ->name('case.search');
    Route::get('/theory/{case?}', TheoryStation::class)
        ->name('theory');
    Route::get('/practical/{case}', PracticalStation::class)
        ->name('practical');
    Route::get('/review', ReviewStation::class)
        ->middleware('station:review')
        ->name('review');
    Route::get('/documents/{document}', [DocumentImageController::class, 'show'])
        ->name('documents.show');
    Route::get('/pdf/{case}', [CasePdfController::class, 'download'])
        ->name('pdf.download');
    Route::get('/pdf/{case}/print', [CasePdfController::class, 'print'])
        ->name('pdf.print');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/admin/users', AdminUsers::class)
        ->middleware('admin')
        ->name('admin.users');
    Route::get('/admin/evaluation-templates', AdminEvaluationTemplates::class)
        ->middleware('admin')
        ->name('admin.evaluation-templates');
});

require __DIR__.'/auth.php';
