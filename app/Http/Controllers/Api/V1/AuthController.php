<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * ログイン・APIトークン発行
     *
     * @param  Request  $request  ログイン情報を含むリクエスト
     * @return JsonResponse ログイン結果とAPIアクセストークン
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // メールアドレスからユーザーを取得
        $user = User::where('email', $validated['email'])->first();

        // パスワードを照合
        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'メールアドレスまたはパスワードが正しくありません。',
            ], 401);
        }

        // APIトークンを発行
        $token = $user->createToken('attendance-api')->plainTextToken;

        return response()->json([
            'message' => 'ログインしました。',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'token' => $token,
        ], 200);
    }

    /**
     * ログアウト・現在のトークンを削除
     *
     * @param  Request  $request  認証済みユーザーのリクエスト
     * @return JsonResponse ログアウト結果
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'ログアウトしました。',
        ], 200);
    }
}
