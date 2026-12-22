<?php

use App\Http\Controllers\Exam\AdminExamController;
use App\Http\Controllers\Exam\MarkingController;
use App\Http\Controllers\Exam\PortalController;
use App\Http\Controllers\Exam\StudentExamController;
use Illuminate\Support\Facades\Route;

// Public catalogue
Route::get('exams', [StudentExamController::class, 'index'])->name('exam.index');
Route::get('exams/test/{slug}', [StudentExamController::class, 'show'])->name('exam.show');

// Student portal (dashboard, mock / section tests, series, results, calculator)
Route::middleware(['auth', 'verified'])->prefix('exams')->name('exam.portal.')->group(function () {
    Route::get('dashboard', [PortalController::class, 'dashboard'])->name('dashboard');
    Route::get('practice', [PortalController::class, 'practice'])->name('practice');
    Route::post('practice/{part}/start', [PortalController::class, 'startPractice'])->middleware('throttle:30,1')->whereNumber('part')->name('practice.start');
    Route::get('mock-tests', [PortalController::class, 'mockTests'])->name('mock');
    Route::get('section-tests', [PortalController::class, 'sectionTests'])->name('section');
    Route::get('test-series', [PortalController::class, 'series'])->name('series');
    Route::get('my-results', [PortalController::class, 'results'])->name('results');
    Route::get('band-calculator', [PortalController::class, 'bandCalculator'])->name('calculator');
});

// Signed audio (signature + owner check inside)
Route::get('exams/attempts/{attempt}/audio/{part}', [StudentExamController::class, 'audio'])
    ->middleware(['auth', 'throttle:120,1'])->whereNumber(['attempt', 'part'])->name('exam.audio');

// Student exam runtime
Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('exams/test/{slug}/start', [StudentExamController::class, 'start'])->middleware('throttle:20,1')->name('exam.start');
    Route::get('exams/attempts/{attempt}', [StudentExamController::class, 'run'])->whereNumber('attempt')->name('exam.run');
    Route::get('exams/attempts/{attempt}/data', [StudentExamController::class, 'data'])->whereNumber('attempt')->name('exam.data');
    Route::post('exams/attempts/{attempt}/save', [StudentExamController::class, 'save'])->middleware('throttle:180,1')->whereNumber('attempt')->name('exam.save');
    Route::post('exams/attempts/{attempt}/advance', [StudentExamController::class, 'advance'])->middleware('throttle:60,1')->whereNumber('attempt')->name('exam.advance');
    Route::post('exams/attempts/{attempt}/speaking/{question}/chunk', [StudentExamController::class, 'uploadSpeakingChunk'])->middleware('throttle:180,1')->whereNumber(['attempt', 'question'])->name('exam.speaking.chunk');
    Route::post('exams/attempts/{attempt}/submit', [StudentExamController::class, 'submit'])->middleware('throttle:30,1')->whereNumber('attempt')->name('exam.submit');
    Route::get('exams/attempts/{attempt}/result', [StudentExamController::class, 'result'])->whereNumber('attempt')->name('exam.result');
    Route::post('exams/attempts/{attempt}/evaluations/{evaluation}/remark', [StudentExamController::class, 'requestRemark'])->middleware('throttle:20,1')->whereNumber(['attempt', 'evaluation'])->name('exam.remark');
    Route::post('exams/series/{id}/buy', [StudentExamController::class, 'buySeries'])->middleware('throttle:payments')->whereNumber('id')->name('exam.series.buy');
});

// Speaking recording playback (student owner or admin/instructor marker)
Route::get('exams/attempts/{attempt}/speaking/{question}/audio', [StudentExamController::class, 'speakingAudio'])
    ->middleware(['auth', 'throttle:120,1'])->whereNumber(['attempt', 'question'])->name('exam.speaking.audio');

// Admin builder
Route::prefix('admin/exams')->name('admin.exam.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [AdminExamController::class, 'index'])->name('index');
    Route::get('import', [AdminExamController::class, 'importForm'])->name('import.form');
    Route::post('import', [AdminExamController::class, 'import'])->name('import');
    Route::post('audio', [AdminExamController::class, 'uploadAudio'])->name('audio');
    Route::post('tests/{test}/publish', [AdminExamController::class, 'togglePublish'])->name('publish');
    Route::post('tests/{test}/difficulty', [AdminExamController::class, 'setDifficulty'])->name('difficulty');
    Route::delete('tests/{test}', [AdminExamController::class, 'destroy'])->name('destroy');
    Route::get('series/create', [AdminExamController::class, 'seriesCreate'])->name('series.create');
    Route::post('series', [AdminExamController::class, 'seriesStore'])->name('series.store');
    Route::post('series/{series}/toggle', [AdminExamController::class, 'seriesToggle'])->name('series.toggle');
    Route::get('bands', [AdminExamController::class, 'bands'])->name('bands');
    Route::put('bands/{table}', [AdminExamController::class, 'bandsUpdate'])->name('bands.update');
});

// Admin MCQ exam builder
Route::prefix('admin/mcq-exams')->name('admin.mcq.')->middleware(['auth', 'admin'])->group(function () {
    $c = \App\Http\Controllers\Exam\McqExamController::class;
    Route::get('/', [$c, 'index'])->name('index');
    Route::get('create', [$c, 'create'])->name('create');
    Route::post('/', [$c, 'store'])->name('store');
    Route::get('{test}', [$c, 'edit'])->name('edit');
    Route::put('{test}', [$c, 'update'])->name('update');
    Route::post('{test}/publish', [$c, 'togglePublish'])->name('publish');
    Route::delete('{test}', [$c, 'destroy'])->name('destroy');
    Route::post('{test}/questions', [$c, 'addQuestion'])->name('q.add');
    Route::put('{test}/questions/{question}', [$c, 'updateQuestion'])->name('q.update');
    Route::delete('{test}/questions/{question}', [$c, 'deleteQuestion'])->name('q.delete');
    Route::post('{test}/questions/{question}/move', [$c, 'moveQuestion'])->name('q.move');
    Route::get('{test}/import', [$c, 'importForm'])->name('import.form');
    Route::post('{test}/import', [$c, 'import'])->name('import');
    Route::get('{test}/results', [$c, 'results'])->name('results');
    Route::get('{test}/results.csv', [$c, 'exportCsv'])->name('results.csv');
});

// Trainer marking console (instructors + admins; role re-checked in the controller)
Route::prefix('marking')->name('marking.')->middleware(['auth', 'verified', 'throttle:120,1'])->group(function () {
    Route::get('/', [MarkingController::class, 'queue'])->name('queue');
    Route::post('{evaluation}/claim', [MarkingController::class, 'claim'])->whereNumber('evaluation')->name('claim');
    Route::post('{evaluation}/release', [MarkingController::class, 'release'])->whereNumber('evaluation')->name('release');
    Route::get('{evaluation}', [MarkingController::class, 'show'])->whereNumber('evaluation')->name('show');
    Route::post('{evaluation}/ai-prescore', [MarkingController::class, 'aiPreScore'])->whereNumber('evaluation')->name('ai_prescore');
    Route::post('{evaluation}', [MarkingController::class, 'submit'])->whereNumber('evaluation')->name('submit');
});
