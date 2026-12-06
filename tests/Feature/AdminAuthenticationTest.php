<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_管理ユーザー_ログイン画面を表示できる(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertStatus(200);
    }

    public function test_管理ユーザー_正しい認証情報でログインできる(): void
    {
        $user = User::factory()->create([
            'email' => 'user3@example.com',
            'password' => bcrypt('password'),
            'admin_status' => true,
        ]);

        $response = $this->post(route('admin.login'), [
            'email' => 'user3@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('admin.list'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_管理ユーザー_登録内容と一致しない場合、バリデーションメッセージが表示される(): void
    {
        $user = User::factory()->create([
            'email' => 'user3@example.com',
            'password' => bcrypt('password'),
            'admin_status' => true,
        ]);

        $response = $this->post(route('admin.login'), [
            'email' => 'user3@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'ログイン情報が登録されていません',
        ]);
        $this->assertGuest();
    }

    public function test_管理ユーザー_一般ユーザーではログインできない(): void
    {
        $user = User::factory()->create([
            'email' => 'user1@example.com',
            'password' => bcrypt('password'),
            'admin_status' => false,
        ]);

        $response = $this->post(route('admin.login'), [
            'email' => 'user1@example.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'ログイン情報が登録されていません',
        ]);
        $this->assertGuest();
    }

    public function test_管理ユーザー__メールアドレスが未入力の場合、バリデーションメッセージが表示される(): void
    {
        $user = User::factory()->create([
            'email' => 'user3@example.com',
            'password' => bcrypt('password'),
            'admin_status' => true,
        ]);

        $response = $this->post(route('admin.login'), [
            'email' => '',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'メールアドレス を入力してください',
        ]);
    }

    public function test_管理ユーザー_パスワードが未入力の場合、バリデーションメッセージが表示される(): void
    {
        $user = User::factory()->create([
            'email' => 'user3@example.com',
            'password' => bcrypt('password'),
            'admin_status' => true,
        ]);

        $response = $this->post(route('admin.login'), [
            'email' => 'user3@example.com',
            'password' => '',
        ]);

        $response->assertSessionHasErrors([
            'password' => 'パスワード を入力してください',
        ]);
    }

    public function test_管理者ユーザー_ログアウトできる(): void
    {
        $user = User::factory()->create([
            'email' => 'user3@example.com',
            'password' => bcrypt('password'),
            'admin_status' => true,
        ]);

        $response = $this->actingAs($user)->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_管理者ユーザー_認証済みユーザーはログインページにアクセスするとリダイレクトされる(): void
    {
        $user = User::factory()->create([
            'email' => 'user3@example.com',
            'password' => bcrypt('password'),
            'admin_status' => true,
        ]);

        $response = $this->actingAs($user)->get(route('admin.login'));

        $response->assertRedirect(route('admin.list'));
    }

    public function test_管理者ユーザー_未認証ユーザーが勤怠一覧ページにアクセスするとログインページが表示される(): void
    {
        $response = $this->get('/admin/attendance/list');

        $response->assertRedirect(route('admin.login'));
    }
}
