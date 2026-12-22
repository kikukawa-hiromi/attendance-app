<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    /**
     * 勤怠情報の更新を許可するか判定
     *
     * 本人または管理ユーザーの場合に更新を許可
     *
     * @param  User  $user  ログインユーザー
     * @param  Attendance  $attendance  勤怠情報
     * @return bool 更新許可フラグ
     */
    public function update(User $user, Attendance $attendance): bool
    {
        // 管理ユーザーはすべての勤怠情報を更新可能
        if ($user->admin_status) {
            return true;
        }

        // 一般ユーザーは自分の勤怠情報のみ更新可能
        return $user->id === $attendance->user_id;
    }

    /**
     * 勤怠情報の削除を許可するか判定
     *
     * 本人または管理ユーザーの場合に削除を許可
     *
     * @param  User  $user  ログインユーザー
     * @param  Attendance  $attendance  勤怠情報
     * @return bool 削除許可フラグ
     */
    public function delete(User $user, Attendance $attendance): bool
    {
        // 管理ユーザーはすべて削除可能
        if ($user->admin_status) {
            return true;
        }

        // 一般ユーザーは自分の勤怠情報のみ削除可能
        return $user->id === $attendance->user_id;
    }
}
