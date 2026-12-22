<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $user = $request->user();

        // 管理者の場合
        if ($user->admin_status) {
            return redirect()->route('admin.list');
        }

        // 一般ユーザーの場合
        return redirect()->route('attendance.index');
    }
}
