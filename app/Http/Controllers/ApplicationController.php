<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    /**
     * 申請一覧画面を表示
     */
    public function index(Request $request)
    {
        // ログインユーザーを取得
        $user = $request->user();

        if ($user->admin_status){
            return app(AdminApplicationController::class)->index();
        }
        return app(UserApplicationController::class)->index($user);
    }
}
