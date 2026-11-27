<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        // ログインユーザーを取得
        $user = $request->user();
        
        // 未ログインの場合
        if (!$user) {
            abort(403);
        }

        // 権限の判定
        $isAdmin = ($role === 'admin');

        if ((bool) $user->admin_status !== $isAdmin) {
            abort(403);
        }

        return $next($request);
    }
}
