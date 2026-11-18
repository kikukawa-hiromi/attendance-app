<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_一般ユーザー_ログイン画面を表示できる(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
    }

    public function test_一般ユーザー_正しい認証情報でログインできる(): void
    {
        $user = User::factory()->create([
            'email' => 'user1@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post(route('login'), [
            'email' => 'user1@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('attendance.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_一般ユーザー_間違ったパスワードではログインできない(): void
    {
        $user = User::factory()->create([
            'email' => 'user1@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post(route('login'), [
            'email' => 'user1@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_一般ユーザー_存在しないメールアドレスではログインできない(): void
    {
        $user = User::factory()->create([
            'email' => 'user1@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post(route('login'), [
            'email' => 'nonexistent@example.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_一般ユーザー_管理者ユーザーではログインできない(): void
    {
        $user = User::factory()->create([
            'email' => 'user3@example.com',
            'password' => bcrypt('password'),
            'admin_status' => true,
        ]);

        $response = $this->post(route('login'), [
            'email' => 'user3@example.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_一般ユーザー_メールアドレスが空だとバリデーションエラーになる(): void
    {
        $user = User::factory()->create([
            'email' => 'user1@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post(route('login'), [
            'email' => '',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_一般ユーザー_パスワードが空だとバリデーションエラーになる(): void
    {
        $user = User::factory()->create([
            'email' => 'user1@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post(route('login'), [
            'email' => 'user1@example.com',
            'password' => '',
        ]);

        $response->assertSessionHasErrors('password');
    }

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

        $response->assertRedirect(route('admin.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_管理ユーザー_間違ったパスワードではログインできない(): void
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

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_管理ユーザー_存在しないメールアドレスではログインできない(): void
    {
        $user = User::factory()->create([
            'email' => 'user3@example.com',
            'password' => bcrypt('password'),
            'admin_status' => true,
        ]);

        $response = $this->post(route('admin.login'), [
            'email' => 'nonexistent@example.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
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

        $response->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_管理ユーザー_メールアドレスが空だとバリデーションエラーになる(): void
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

        $response->assertSessionHasErrors('email');
    }

    public function test_管理ユーザー_パスワードが空だとバリデーションエラーになる(): void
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

        $response->assertSessionHasErrors('password');
    }

    public function test_一般ユーザー_ログアウトできる(): void
    {
        $user = User::factory()->create([
            'email' => 'user1@example.com',
            'password' => bcrypt('password'),
            'admin_status' => false,
        ]);

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_一般ユーザー_認証済みユーザーはログインページにアクセスするとリダイレクトされる(): void
    {
        $user = User::factory()->create([
            'email' => 'user1@example.com',
            'password' => bcrypt('password'),
            'admin_status' => false,
        ]);

        $response = $this->actingAs($user)->get(route('login'));

        $response->assertRedirect(route('attendance.index'));
    }

    public function test_一般ユーザー_未認証ユーザーが勤怠ページにアクセスするとログインページが表示される(): void
    {
        $response = $this->get('/attendance');

        $response->assertRedirect(route('login'));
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

        $response->assertRedirect(route('admin.index'));
    }

    public function test_管理者ユーザー_未認証ユーザーが勤怠一覧ページにアクセスするとログインページが表示される(): void
    {
        $response = $this->get('/admin/attendance/list');

        $response->assertRedirect(route('admin.login'));
    }
}
