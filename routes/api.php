<?php

use App\Http\Controllers\DecisionController;
use Illuminate\Support\Facades\Route;

Route::post('/decisions', [DecisionController::class, 'store']);
Route::post('/decisions/{id}/pick', [DecisionController::class, 'pick']);
Route::post('/decisions/{id}/reroll', [DecisionController::class, 'reroll']);
Route::post('/decisions/{id}/feedback', [DecisionController::class, 'feedback']);
Route::get('/decisions', [DecisionController::class, 'index']);
Route::get('/decisions/{id}', [DecisionController::class, 'show']);
