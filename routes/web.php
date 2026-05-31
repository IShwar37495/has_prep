<?php

use App\Http\Controllers\ExamController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuizAttemptController;
use App\Http\Controllers\StudyProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/projects', [StudyProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [StudyProjectController::class, 'store'])->name('projects.store');
    Route::get('/projects/{project}', [StudyProjectController::class, 'show'])->name('projects.show');
    Route::delete('/projects/{project}', [StudyProjectController::class, 'destroy'])->name('projects.destroy');
    Route::get('/projects/{project}/folders/{folder}', [StudyProjectController::class, 'folder'])->name('projects.folder');
    Route::post('/projects/{project}/folders', [StudyProjectController::class, 'createFolder'])->name('projects.folders.store');
    Route::post('/projects/{project}/files', [StudyProjectController::class, 'uploadFile'])->name('projects.files.store');
    Route::post('/projects/{project}/video-links', [StudyProjectController::class, 'addVideoLink'])->name('projects.video-links.store');
    Route::post('/projects/{project}/quizzes', [StudyProjectController::class, 'addQuiz'])->name('projects.quizzes.store');
    Route::get('/projects/{project}/files/{item}/download', [StudyProjectController::class, 'download'])->name('projects.files.download');
    Route::delete('/projects/{project}/items/{item}', [StudyProjectController::class, 'destroyItem'])->name('projects.items.destroy');

    Route::get('/exams/{exam}', [ExamController::class, 'show'])
        ->whereIn('exam', ['upsc', 'has'])
        ->name('exams.show');

    Route::get('/exams/{exam}/previous-year', [ExamController::class, 'previousYear'])
        ->whereIn('exam', ['upsc', 'has'])
        ->name('exams.previous-year');

    Route::post('/quizzes/{quiz:slug}/attempts', [QuizAttemptController::class, 'store'])
        ->name('attempts.store');

    Route::get('/attempts/{attempt}', [QuizAttemptController::class, 'show'])
        ->name('attempts.show');

    Route::post('/attempts/{attempt}/submit', [QuizAttemptController::class, 'submit'])
        ->name('attempts.submit');

    Route::get('/attempts/{attempt}/result', [QuizAttemptController::class, 'result'])
        ->name('attempts.result');
});

require __DIR__.'/auth.php';
