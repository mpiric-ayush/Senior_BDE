<?php

use App\Http\Controllers\AgentController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('agent.form'));
Route::get('/agent', [AgentController::class, 'showForm'])->name('agent.form');
Route::post('/agent/execute', [AgentController::class, 'execute'])->name('agent.execute');
