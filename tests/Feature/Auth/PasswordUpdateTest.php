<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        // 画面を移動せずに更新するため、結果は JSON で返る
        $response->assertOk()->assertJson(['success' => true]);

        $this->assertTrue(Hash::check('new-password', $user->refresh()->password));
    }

    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_other_devices_are_logged_out_when_password_is_updated(): void
    {
        [$user, $other] = User::factory()->count(2)->create();
        $token = $user->remember_token;
        foreach ([$user, $other] as $owner) {
            DB::table('sessions')->insert(['id' => "device-{$owner->id}", 'user_id' => $owner->id, 'payload' => '', 'last_activity' => time()]);
        }

        $this->actingAs($user)->put('/password', [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk();

        $this->assertAuthenticatedAs($user); // 今使っている端末は、そのまま
        $this->assertNotSame($token, $user->fresh()->remember_token);
        $this->assertSame([$other->id], DB::table('sessions')->pluck('user_id')->all());
    }

    public function test_new_password_needs_eight_characters(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/password', [
            'current_password' => 'password',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }
}
