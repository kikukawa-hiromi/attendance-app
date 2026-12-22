<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAttendanceRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * 勤怠詳細画面を表示
     *
     * @param  Request  $request  HTTPリクエスト
     * @param  string  $id  申請情報ID
     * @return View 勤怠詳細画面
     */
    public function show(Request $request, string $id): View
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
     *
     * @param  UpdateAttendanceRequest  $request  HTTPリクエスト
     * @param  string  $id  勤怠ID or 日付（未登録時）
     * @return RedirectResponse リダイレクトレスポンス
     */
    public function update(UpdateAttendanceRequest $request, string $id): RedirectResponse
    {
        // ログインユーザーを取得
        $user = $request->user();

        if ($user->admin_status) {
            return app(AdminAttendanceController::class)->update($request, $id);
        }

        return app(UserAttendanceController::class)->update($request, $id);
    }
}
