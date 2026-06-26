<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

use App\Http\Controllers\GitlabReportController;
Route::get('/gitlab-report', [GitlabReportController::class, 'index']);
Route::get('/gitlab-board', [GitlabReportController::class, 'board']);
