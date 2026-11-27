<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    /**
     * 申請一覧画面を表示
     */
    public function list(Request $request)
    {
        // ログインユーザーを取得
        $user = $request->user();

        // 申請情報を取得
        $formattedApplications = $user->applications()
            ->latest('date')
            ->get()
            ->transform(function ($application) {
                // date を Y/m/d 形式に変換する場合
                $application->application_date = $application->created_at;
                // date を Y/m/d 形式に変換する場合
                $application->date = $application->formatDate();
                return $application;
            });

        return view('user.user-application-list', compact('user','formattedApplications'));
    }

    public function index(Request $request)
    {
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * 申請詳細画面を表示
     */
    public function show(Request $request, $application)
    {
        // 登録ユーザーを取得
        $application = Application::with(['user', 'breaks'])->findOrFail($application);
        $application->year = $application->formatDate('Y年');
        $application->date = $application->formatDate('m月d日');
        $application->application = $application->approval_status;

        $user = $application->user;

        return view('user.user-detail', [
            'user' => $user,
            'data' => $application,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
