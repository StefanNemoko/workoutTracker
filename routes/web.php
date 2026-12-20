<?php

use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\FoodController;
use App\Http\Controllers\FoodLogController;
use App\Http\Controllers\HistoryController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SetLogController;
use App\Http\Controllers\WorkoutController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/', [WorkoutController::class, 'index'])->name('home');
    Route::get('/workouts/create', [WorkoutController::class, 'create']);
    Route::post('/workouts', [WorkoutController::class, 'store']);
    Route::get('/workouts/{workout}/edit', [WorkoutController::class, 'edit']);
    Route::put('/workouts/{workout}', [WorkoutController::class, 'update']);
    Route::delete('/workouts/{workout}', [WorkoutController::class, 'destroy']);

    Route::post('/workouts/{workout}/start', [SessionController::class, 'start']);
    Route::get('/session', [SessionController::class, 'show']);
    Route::post('/session/finish', [SessionController::class, 'finish']);
    Route::delete('/session', [SessionController::class, 'discard']);
    Route::put('/session-exercises/{sessionExercise}/sets/{number}', [SetLogController::class, 'update'])->whereNumber('number');
    Route::delete('/session-exercises/{sessionExercise}/sets/{number}', [SetLogController::class, 'destroy'])->whereNumber('number');

    Route::get('/history', [HistoryController::class, 'index']);
    Route::get('/history/{session}', [HistoryController::class, 'show']);

    Route::get('/food', [FoodController::class, 'index']);
    Route::get('/foods/barcode/{barcode}', [FoodController::class, 'lookup'])->middleware('throttle:60,1');
    Route::post('/foods', [FoodController::class, 'store']);
    Route::put('/foods/{food}', [FoodController::class, 'update']);
    Route::put('/food-logs/{uuid}', [FoodLogController::class, 'update'])->whereUuid('uuid');
    Route::delete('/food-logs/{uuid}', [FoodLogController::class, 'destroy'])->whereUuid('uuid');

    Route::get('/exercises', [ExerciseController::class, 'index']);
    Route::post('/exercises', [ExerciseController::class, 'store']);
    Route::get('/exercises/{exercise}', [ExerciseController::class, 'show']);
    Route::put('/exercises/{exercise}', [ExerciseController::class, 'update']);
    Route::delete('/exercises/{exercise}', [ExerciseController::class, 'destroy']);
});
