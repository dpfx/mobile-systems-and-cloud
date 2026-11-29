<?php

use App\Http\Controllers\FaultReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FaultReportController::class, 'index'])->name('reports.index');
Route::get('/reports/create', [FaultReportController::class, 'create'])->name('reports.create');
Route::post('/reports/suggest', [FaultReportController::class, 'suggest'])->name('reports.suggest');
Route::post('/reports', [FaultReportController::class, 'store'])->name('reports.store');
Route::get('/reports/{report}', [FaultReportController::class, 'show'])->name('reports.show');
