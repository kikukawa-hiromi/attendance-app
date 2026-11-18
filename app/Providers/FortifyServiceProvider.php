<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\LogoutResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // ログインレスポンスのバインド
        $this->app->singleton(
            LoginResponseContract::class,
            LoginResponse::class
        );

        // ログアウトレスポンスのバインド
        $this->app->singleton(
            LogoutResponseContract::class,
            LogoutResponse::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        // 認証ビューの設定
        Fortify::loginView(function (Request $request) {
            if ($request->is('admin/login')) {
                return view('admin.admin-login'); // 管理者用ログイン画面
            }
            return view('user.user-login'); // 一般ユーザー用ログイン画面
        });

        Fortify::registerView(function () {
            return view('user.register');
        });

        // ログイン処理のカスタムクロージャを登録
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::where('email', $request->email)->first();

            // ユーザー存在チェック・パスワード照合
            if (!$user || !Hash::check($request->input('password'),$user->password)) {
                return null;
            }

            // 管理者用ログイン画面か判定
            $isAdminLogin = $request->is('admin/login');

            // ログイン画面とユーザー権限の整合性を確認
            if ($isAdminLogin !== (bool) $user->admin_status) {

                throw ValidationException::withMessages([
                    Fortify::username() => [
                        $isAdminLogin
                            ? '一般用アカウントは管理者用ログイン画面からログインできません。'
                            : '管理者アカウントは一般用ログイン画面からログインできません。',
                    ],
                ]);
            }

            return $user;
        });
    }
}
