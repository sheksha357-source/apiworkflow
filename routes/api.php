<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\PostCotroller;
use App\Http\Controllers\API\UserPdfController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');



Route::post('signup', [AuthController::class, 'signup']);

Route::post('login',[AuthController::class,'login']);



Route::middleware('auth:sanctum')->group(function(){
    Route::apiResource('posts',PostCotroller::class);
    Route::post('logout',[AuthController::class,'logout']);
    Route::get('devices', [AuthController::class, 'devices']);
    Route::post('logout-other-devices', [AuthController::class, 'logoutOtherDevices']);
    Route::get('user/pdf', [UserPdfController::class, 'download']);
    Route::get('users/csv', [UserPdfController::class, 'downloadAllUsersCsv']);

});
