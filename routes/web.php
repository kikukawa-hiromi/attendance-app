<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AttendanceController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});
Route::get('/admin/', function () {
    return redirect()->route('admin.login');
});

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthenticatedSessionController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [AuthenticatedSessionController::class, 'store']);
});
Route::post('/admin/logout', [AuthenticatedSessionController::class, 'destroy'])->name('admin.logout');

// 一般ユーザー
Route::middleware(['auth', 'role:user'])->group(function () {
    // 出勤登録画面を表示
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    // 出勤登録、退勤更新、休憩登録・更新
    Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
    // 勤怠一覧画面を表示
    Route::get('/attendance/list', [AttendanceController::class, 'list'])->name('attendance.list');
    // 勤怠詳細画面を表示
    Route::get('/attendance/{attendance}', [AttendanceController::class, 'show'])->name('attendance.show');
    // 勤怠修正申請
    Route::post('/attendance/{attendance}', [AttendanceController::class, 'update'])->name('attendance.update');
    // 申請一覧画面を表示
    Route::get('/stamp_correction_request/list', [ApplicationController::class, 'list'])->name('application.list');
    // 申請詳細画面を表示
    Route::get('/application/{application}', [ApplicationController::class, 'show'])->name('application.show');
});

// 管理者
Route::middleware(['auth', 'role:admin'])->group(function () {
    // 勤怠一覧画面を表示（管理者ユーザー用）
    Route::get('/admin/attendance/list', [AdminController::class, 'index'])->name('admin.index');
});