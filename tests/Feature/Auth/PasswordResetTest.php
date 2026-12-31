<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\CustomResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, CustomResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, CustomResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, CustomResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }

    public function test_all_devices_are_logged_out_when_password_is_reset(): void
    {
        [$user, $other] = User::factory()->count(2)->create();
        foreach ([$user, $other] as $owner) {
            DB::table('sessions')->insert(['id' => "device-{$owner->id}", 'user_id' => $owner->id, 'payload' => '', 'last_activity' => time()]);
        }

        $this->post('/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasNoErrors();

        $this->assertSame([$other->id], DB::table('sessions')->pluck('user_id')->all());
    }

    public function test_only_google_users_are_told_they_can_log_in_with_google(): void
    {
        $body = fn (User $user) => (string) (new CustomResetPassword('token'))->toMail($user)->render();

        $this->assertStringContainsString('Googleでもログインできます', $body(User::factory()->create(['social_id' => 'google-id'])));
        $this->assertStringNotContainsString('Google', $body(User::factory()->create()));
    }

    public function test_google_user_can_use_both_ways_after_reset(): void
    {
        $user = User::factory()->create(['social_id' => 'google-id']);

        $this->post('/reset-password', [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => 'new-password', 'password_confirmation' => 'new-password',
        ])->assertSessionHasNoErrors();

        $this->assertSame('google-id', $user->fresh()->social_id); // Googleとのつながりは残る
        $this->post('/login', ['email' => $user->email, 'password' => 'new-password']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_nobody_can_find_out_whether_an_email_is_registered(): void
    {
        $user = User::factory()->create();
        $send = fn (string $email) => $this->post('/forgot-password', ['email' => $email])->assertSessionHasNoErrors()->getSession()->get('status');
        $same = __('passwords.sent');

        Notification::fake();
        $this->assertSame($same, $send('nobody@example.com'));
        Notification::assertNothingSent();
        $this->assertSame($same, $send($user->email));
        $this->assertSame($same, $send($user->email)); // 続けて送ったとき
        Notification::assertSentToTimes($user, CustomResetPassword::class, 1);

        // 60秒たつまでは送らず、たったら送る
        $this->travel(58)->seconds();
        $send($user->email);
        Notification::assertSentToTimes($user, CustomResetPassword::class, 1);
        $this->travel(5)->seconds();
        $send($user->email);
        Notification::assertSentToTimes($user, CustomResetPassword::class, 2);

        // メールを送れなかったとき
        $this->travel(1)->hours();
        Password::shouldReceive('sendResetLink')->once()->andThrow(new \RuntimeException('送れない'));
        $this->assertSame($same, $send($user->email));
    }

    public function test_reset_error_is_the_same_whether_registered_or_not(): void
    {
        foreach ([User::factory()->create()->email, 'nobody@example.com'] as $email) {
            $this->post('/reset-password', ['token' => 'wrong', 'email' => $email, 'password' => 'new-password', 'password_confirmation' => 'new-password'])
                ->assertSessionHasErrors(['email' => __('passwords.token')]);
        }
    }

    public function test_reset_password_needs_eight_characters(): void
    {
        $user = User::factory()->create();

        $this->post('/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ])->assertSessionHasErrors(['password' => 'パスワード は 8 文字以上で入力してください。']);
    }
}
