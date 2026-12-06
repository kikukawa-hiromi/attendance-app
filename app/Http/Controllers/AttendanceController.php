<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAttendanceRequest;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    /**
     * 勤怠詳細画面を表示
     */
    public function show(Request $request, string $id)
    {
        // ログインユーザーを取得
        $user = $request->user();

        if ($user->admin_status) {
            return app(AdminAttendanceController::class)->show($id);
        }
        return app(UserAttendanceController::class)->show($user, $id);
    }

    /**
     * 申請修正の登録
     */
    public function update(UpdateAttendanceRequest $request, string $id)
    {
        // ログインユーザーを取得
        $user = $request->user();

        if ($user->admin_status) {
            return app(AdminAttendanceController::class)->update($request, $id);
        }
        return app(UserAttendanceController::class)->update($request, $id);
    }
}
