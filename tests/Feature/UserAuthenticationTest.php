<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserAuthenticationTest extends TestCase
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

    public function test_一般ユーザー_メールアドレスが未入力の場合、バリデーションメッセージが表示される(): void
    {
        $user = User::factory()->create([
            'email' => 'user1@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post(route('login'), [
            'email' => '',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'メールアドレス を入力してください',
        ]);
    }

    public function test_一般ユーザー_パスワードが未入力の場合、バリデーションメッセージが表示される(): void
    {
        $user = User::factory()->create([
            'email' => 'user1@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post(route('login'), [
            'email' => 'user1@example.com',
            'password' => '',
        ]);

        $response->assertSessionHasErrors([
            'password' => 'パスワード を入力してください',
        ]);
    }

    public function test_一般ユーザー_登録内容と一致しない場合、バリデーションメッセージが表示される(): void
    {
        $user = User::factory()->create([
            'email' => 'user1@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post(route('login'), [
            'email' => 'user1@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'ログイン情報が登録されていません',
        ]);
        $this->assertGuest();
    }

    public function test_一般ユーザー_管理者ユーザーでログインした場合、バリデーションメッセージが表示される(): void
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

        $response->assertSessionHasErrors([
            'email' => 'ログイン情報が登録されていません',
        ]);
        $this->assertGuest();
    }
}
