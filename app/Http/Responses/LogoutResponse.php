<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;

class LogoutResponse implements LogoutResponseContract
{
    public function toResponse($request)
    {
        // /admin/logout などの管理者パスから送信された場合
        if ($request->is('admin/*')) {
            return redirect()->route('admin.login');
        }

        // 一般ユーザーの場合
        return redirect()->route('login');
    }
}
