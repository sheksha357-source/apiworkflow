<?php

use App\Http\Controllers\UserImportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/uploadfile', [UserImportController::class, 'index']);
Route::post('/uploadfile/import-batch', [UserImportController::class, 'importBatch']);
