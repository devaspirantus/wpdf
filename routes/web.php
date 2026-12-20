<?php

use App\Http\Controllers\CasePdfController;
use App\Http\Controllers\DocumentImageController;
use App\Http\Controllers\ProfileController;
use App\Livewire\Admin\Branches as AdminBranches;
use App\Livewire\Admin\Cases as AdminCases;
use App\Livewire\Admin\EvaluationTemplates as AdminEvaluationTemplates;
use App\Livewire\Admin\Pdfs as AdminPdfs;
use App\Livewire\Admin\Professions as AdminProfessions;
use App\Livewire\Admin\TaskCards as AdminTaskCards;
use App\Livewire\Admin\Users as AdminUsers;
use App\Livewire\CaseSearch;
use App\Livewire\PracticalStation;
use App\Livewire\ReviewStation;
use App\Livewire\TheoryStation;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/search', CaseSearch::class)
        ->name('case.search');
    Route::get('/theory/{case?}', TheoryStation::class)
        ->middleware('station:theory')
        ->name('theory');
    Route::get('/practical/{case}', PracticalStation::class)
        ->middleware('station:practical')
        ->name('practical');
    Route::get('/review', ReviewStation::class)
        ->middleware('station:review')
        ->name('review');
    Route::get('/documents/{document}', [DocumentImageController::class, 'show'])
        ->middleware('station:review')
        ->name('documents.show');
    Route::get('/pdf/{case}', [CasePdfController::class, 'download'])
        ->middleware('station:review')
        ->name('pdf.download');
    Route::get('/pdf/{case}/print', [CasePdfController::class, 'print'])
        ->middleware('station:review')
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
    Route::get('/admin/branches', AdminBranches::class)
        ->middleware('admin')
        ->name('admin.branches');
    Route::get('/admin/professions', AdminProfessions::class)
        ->middleware('admin')
        ->name('admin.professions');
    Route::get('/admin/task-cards', AdminTaskCards::class)
        ->middleware('admin')
        ->name('admin.task-cards');
    Route::get('/admin/cases', AdminCases::class)
        ->middleware('admin')
        ->name('admin.cases');
    Route::get('/admin/pdfs', AdminPdfs::class)
        ->middleware('admin')
        ->name('admin.pdfs');
});

require __DIR__.'/auth.php';
