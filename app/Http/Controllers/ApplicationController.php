<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    /**
     * 申請一覧画面を表示
     *
     * @param  Request  $request  HTTPリクエスト
     * @return View 申請一覧画面
     */
    public function index(Request $request): View
    {
        // ログインユーザーを取得
        $user = $request->user();

        if ($user->admin_status) {
            return app(AdminApplicationController::class)->index();
        }

        return app(UserApplicationController::class)->index($user);
    }
}
