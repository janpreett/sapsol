<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ResumeController;

// API route to upload resume
Route::post('/resume', [ResumeController::class, 'upload']);

// API route to run AI agent and match resume to SAP role
Route::post('/match', [ResumeController::class, 'match']);

