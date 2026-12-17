<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_is_logged_in(): void
    {
        $response = $this->post('/register', [
            'name' => '山田太郎',
            'email' => 'taro@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'taro@example.com']);
    }

    public function test_register_validation_messages(): void
    {
        User::factory()->create(['email' => 'dup@example.com']);

        $this->from('/register')->post('/register', [])
            ->assertRedirect('/register')
            ->assertSessionHasErrors([
                'name' => 'お名前を入力してください。',
                'email' => 'メールアドレスを入力してください。',
                'password' => 'パスワードを入力してください。',
            ]);

        $this->from('/register')->post('/register', [
            'name' => 'a', 'email' => 'dup@example.com', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors([
            'email' => 'このメールアドレスは既に登録されています。',
            'password' => 'パスワードは8文字以上で入力してください。',
        ]);

        $this->from('/register')->post('/register', [
            'name' => 'a', 'email' => 'bad', 'password' => 'password123', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors([
            'email' => 'メールアドレスはメール形式で入力してください。',
            'password' => 'パスワードと一致しません。',
        ]);
    }

    public function test_user_can_login(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'ログイン情報が登録されていません。']);
        $this->assertGuest();
    }

    public function test_login_validation_messages(): void
    {
        $this->from('/login')->post('/login', [])
            ->assertSessionHasErrors([
                'email' => 'メールアドレスを入力してください。',
                'password' => 'パスワードを入力してください。',
            ]);
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
