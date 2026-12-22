<?php

use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/
// 公開API（認証不要）
Route::post('v1/login', [AuthController::class, 'login']);
Route::get('v1/attendance-records', [AttendanceController::class, 'index'])->name('attendance-records.index');
Route::get('v1/attendance-records/{attendance}', [AttendanceController::class, 'show'])->name('attendance-records.show');

// 公開API（sanctum認証）
Route::middleware('auth:sanctum')->group(function () {
    Route::post('v1/logout', [AuthController::class, 'logout']);
    Route::post('v1/attendance-records', [AttendanceController::class, 'store'])->name('attendance-records.store');
    Route::put('v1/attendance-records/{attendance}', [AttendanceController::class, 'update'])->name('attendance-records.update');
    Route::delete('v1/attendance-records/{attendance}', [AttendanceController::class, 'destroy'])->name('attendance-records.destroy');
});
