<?php

use App\Http\Controllers\Web\PredictionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Public prediction form routes
Route::get('/predict', [PredictionController::class, 'index'])->name('predict.form');
Route::post('/predict', [PredictionController::class, 'store'])->name('predict.submit');

// Add basic auth routes for Filament
Route::get('/login', function () {
    return redirect('/admin/login');
})->name('login');
