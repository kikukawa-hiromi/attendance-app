<?php

use App\Http\Controllers\AdminApplicationController;
use App\Http\Controllers\AdminAttendanceController;
use App\Http\Controllers\AdminStaffController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\UserApplicationController;
use App\Http\Controllers\UserAttendanceController;
use App\Http\Controllers\UserAttendanceReportController;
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
Route::middleware(['auth', 'verified', 'role:user'])->group(function () {
    // 出勤登録画面を表示
    Route::get('/attendance', [UserAttendanceController::class, 'index'])->name('attendance.index');
    // 出勤登録、退勤更新、休憩登録・更新
    Route::post('/attendance', [UserAttendanceController::class, 'store'])->name('attendance.store');
    // 勤怠一覧画面を表示
    Route::get('/attendance/list', [UserAttendanceController::class, 'list'])->name('attendance.list');
    // 申請詳細画面を表示
    Route::get('/application/{id}', [UserApplicationController::class, 'show'])->name('user.application.show');
    // マイ勤怠レポート画面を表示
    Route::get('/attendance/report', [UserAttendanceReportController::class, 'index'])->name('report.index');
});

// 管理者
Route::middleware(['auth', 'verified', 'role:admin'])->group(function () {
    // 勤怠一覧画面を表示
    Route::get('/admin/attendance/list', [AdminAttendanceController::class, 'list'])->name('admin.list');
    // 申請詳細画面を表示
    Route::get('/stamp_correction_request/approve/{id}', [AdminApplicationController::class, 'show'])->name('application.show');
    // 修正申請承認
    Route::post('/stamp_correction_request/approve/{id}', [AdminApplicationController::class, 'update'])->name('application.update');
    // スタッフ一覧画面を表示
    Route::get('/admin/staff/list', [AdminStaffController::class, 'index'])->name('staff.index');
    // スタッフ別勤怠一覧画面を表示
    Route::get('/admin/attendance/staff/{id}', [AdminStaffController::class, 'list'])->name('staff.list');
    // スタッフ別勤怠一覧CSV出力を
    Route::post('/export', [AdminStaffController::class, 'export'])->name('staff.export');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // 勤怠詳細画面を表示
    Route::get('/attendance/{id}', [AttendanceController::class, 'show'])->name('attendance.show');
    // 勤怠修正申請
    Route::post('/attendance/{id}', [AttendanceController::class, 'update'])->name('attendance.update');
    // 申請一覧画面を表示
    Route::get('/stamp_correction_request/list', [ApplicationController::class, 'index'])->name('application.index');
});
