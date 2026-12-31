<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

/**
 * Googleログイン（Googleにはつながない）
 */
class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private function loginWithGoogle(string $id, string $email): void
    {
        $user = (new GoogleUser)->map(['id' => $id, 'name' => '新しい人', 'email' => $email]);
        $driver = Mockery::mock();
        $driver->allows('stateless')->andReturnSelf();
        $driver->allows('user')->andReturn($user);
        Socialite::shouldReceive('driver')->andReturn($driver);

        $this->get('/auth/google/callback')->assertRedirect('/portfolios');
    }

    private function canLogin(string $email): bool
    {
        auth()->logout();
        $this->post('/login', ['email' => $email, 'password' => 'password']);

        return auth()->check();
    }

    public function test_new_user_can_use_the_service(): void
    {
        $this->loginWithGoogle('g1', 'new@example.com');

        $this->assertAuthenticated();
        foreach (['/portfolios/create', '/profile', '/advices/create', '/bookmarks'] as $page) {
            $this->get($page)->assertOk();
        }
    }

    public function test_password_set_by_someone_else_stops_working(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'owner@example.com']);
        DB::table('sessions')->insert(['id' => 'someone', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        $this->assertTrue($this->canLogin('owner@example.com'));
        auth()->logout();

        $this->loginWithGoogle('g1', 'owner@example.com');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseMissing('sessions', ['id' => 'someone']);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertFalse($this->canLogin('owner@example.com'));
    }

    public function test_verified_user_keeps_password(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->loginWithGoogle('g1', 'owner@example.com');

        $this->assertAuthenticatedAs($user);
        $this->assertSame('g1', $user->fresh()->social_id);
        $this->assertTrue($this->canLogin('owner@example.com'));
    }
}
