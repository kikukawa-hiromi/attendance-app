<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserApplicationController extends Controller
{
    /**
     * 申請一覧画面を表示
     *
     * @param  User  $user  ログインユーザー
     * @return View 申請一覧画面
     */
    public function index(User $user): View
    {
        // 申請情報を取得
        $formattedApplications = Application::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->transform(function ($application) {
                $application->application_date = Carbon::parse($application->created_at)->format('Y/m/d');
                $application->date = Carbon::parse($application->attendance->date)->format('Y/m/d');
                $application->approval_status = $application->approval_status_label;

                return $application;
            });

        return view('user.user-application-list', compact('user', 'formattedApplications'));
    }

    /**
     * 申請詳細画面を表示
     *
     * @param  Request  $request  HTTPリクエスト
     * @param  string  $id  申請情報ID
     * @return View 申請詳細画面
     */
    public function show(Request $request, string $id): View
    {
        // 登録ユーザーを取得
        $application = Application::with(['user', 'breaks'])->findOrFail($id);
        $targetDate = Carbon::parse($application->attendance->date);
        $application->year = $targetDate->format('Y年');
        $application->date = $targetDate->format('m月d日');
        $application->application = $application->approval_status;

        $user = $application->user;

        return view('user.user-detail', [
            'user' => $user,
            'data' => $application,
        ]);
    }
}
