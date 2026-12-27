<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\TombController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\AppVersionController;
use App\Http\Controllers\FamilyTreeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\AiAgentController;
use App\Http\Controllers\AuthOtpController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post('/search/tomb',[TombController::class,'searchTombApi']);


Route::post('/search/tomb/place',[TombController::class,'searchTombByPlaceApi']);



Route::post('/search/tomb/block',[TombController::class,'searchTombByBlockApi']);

Route::post('/search/tomb/date',[TombController::class,'searchTombByDateApi']);




Route::post('/get/block',[BlockController::class,'getBlockApi']);


Route::post('/get/user/phone',[UserController::class,'getUserByPhoneApi']);
Route::post('/login/email',[UserController::class,'loginByEmailApi']);

Route::post('/auth/otp/request', [AuthOtpController::class, 'requestOtp']);
Route::post('/auth/otp/verify', [AuthOtpController::class, 'verifyOtp']);
Route::post('/auth/register/otp/request', [AuthOtpController::class, 'requestRegisterOtp']);
Route::post('/auth/register/otp/verify', [AuthOtpController::class, 'verifyRegisterOtp']);
Route::post('/auth/session/check', [AuthOtpController::class, 'checkDeviceSession']);
Route::post('/auth/session/presence', [AuthOtpController::class, 'updateDevicePresence']);
Route::post('/auth/session/logout', [AuthOtpController::class, 'logoutDeviceSession']);






Route::post('/get/news',[NewsController::class,'getNews']);


Route::post('/get/users',[UserController::class,'getUsers']);






Route::post('/upload-image', [UserController::class, 'uploadImageApi']);

Route::post('/upload-image/{id}',[UserController::class,'uploadUpadteImageApi']);

Route::post('/register',[UserController::class,'registerApi']);

Route::post('/edit/user',[UserController::class,'editUserApi']);

Route::post('/delete/user',[UserController::class,'deleteUserApi']);


Route::post('/search/users',[UserController::class,'getAllUserByNameApi']);

Route::post('/add/tomb',[TombController::class,'addTombApi']);

Route::post('/upload-death', [TombController::class, 'uploadImageDeathApi']);

Route::post('/upload-shahed', [TombController::class, 'uploadImageShahedApi']);


Route::post('/edit/tomb',[TombController::class,'editTombApi']);


Route::post('/upload-image-update/{id}',[TombController::class,'uploadUpadteImageApi']);

Route::get('/setting/app/{id}',[AppVersionController::class,'getSettingApp']);



Route::post('/update/token',[UserController::class,'updateTokenApi']);

Route::post('/get/notification',[NotificationController::class,'getNotificationApiForUser']);

Route::post('/update/notification/userView',[NotificationController::class,'UpdateNotificationUserView']);

Route::get('/family-tree', [FamilyTreeController::class, 'getFamilyTreeApi']);
Route::post('/get/family-tree', [FamilyTreeController::class, 'getFamilyTreeApi']);
Route::post('/family-tree/submit-request', [FamilyTreeController::class, 'submitUpdateRequestApi']);

Route::get('/ai-assistant/config', [AiAgentController::class, 'mobileConfigApi']);
Route::post('/ai-assistant/ask', [AiAgentController::class, 'mobileAskApi']);




// addTombApi








