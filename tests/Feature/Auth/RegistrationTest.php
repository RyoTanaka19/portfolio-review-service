<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => true,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('portfolios.index', absolute: false));
    }

    public function test_agreeing_to_the_terms_is_required(): void
    {
        $input = ['name' => '見本', 'email' => 'user@example.com', 'password' => 'password', 'password_confirmation' => 'password'];

        foreach ([$input, [...$input, 'terms' => false]] as $body) {
            $this->post('/register', $body)
                ->assertSessionHasErrors(['terms' => '利用規約とプライバシーポリシー への同意が必要です。']);
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_password_needs_eight_characters(): void
    {
        $this->post('/register', [
            'name' => '見本',
            'email' => 'user@example.com',
            'password' => '1234567',
            'password_confirmation' => '1234567',
            'terms' => true,
        ])->assertSessionHasErrors(['password' => 'パスワード は 8 文字以上で入力してください。']);

        $this->assertGuest();
    }

    public function test_only_ten_accounts_can_be_registered_in_an_hour_from_the_same_address(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->register($i, '203.0.113.1')->assertSessionHasNoErrors();
        }
        $this->register(11, '203.0.113.1')->assertSessionHasErrors('email');
        $this->assertDatabaseCount('users', 10);

        // ほかの接続元の人は、登録できる
        $this->register(12, '203.0.113.2')->assertSessionHasNoErrors();

        // 1時間たつと、また登録できる
        $this->travel(61)->minutes();
        $this->register(13, '203.0.113.1')->assertSessionHasNoErrors();
    }

    public function test_input_mistakes_are_not_counted(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $this->post('/register', ['email' => 'まちがい'])->assertSessionHasErrors('email');
        }

        $this->register(1, '203.0.113.1')->assertSessionHasNoErrors();
        $this->assertDatabaseCount('users', 1);
    }

    private function register(int $number, string $address)
    {
        auth()->logout();

        return $this->flushSession()->withHeader('CF-Connecting-IP', $address)->post('/register', [
            'name' => "見本{$number}",
            'email' => "user{$number}@example.com",
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => true,
        ]);
    }
}
