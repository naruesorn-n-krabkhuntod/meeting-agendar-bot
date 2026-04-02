<?php

use App\Http\Controllers\MeetingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [MeetingController::class, 'index'])->name('meeting.index');
Route::post('/updates', [MeetingController::class, 'store'])->name('meeting.store');
Route::post('/analyze', [MeetingController::class, 'analyze'])->name('meeting.analyze');
Route::post('/clear', [MeetingController::class, 'clear'])->name('meeting.clear');
Route::post('/import', [MeetingController::class, 'importCsv'])->name('meeting.import');
Route::get('/template', [MeetingController::class, 'downloadTemplate'])->name('meeting.template');
