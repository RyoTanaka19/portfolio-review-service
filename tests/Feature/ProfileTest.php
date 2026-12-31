<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        // 画面を移動せずに更新するため、結果は JSON で返る
        $response->assertOk()->assertJson(['success' => true]);

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        // 画面を移動せずに更新するため、結果は JSON で返る
        $response->assertOk()->assertJson(['success' => true]);

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_received_notifications_are_deleted_with_the_account(): void
    {
        [$user, $other] = User::factory()->count(2)->create();
        foreach ([$user, $other] as $owner) {
            $owner->notifications()->create(['id' => Str::uuid(), 'type' => 'test', 'data' => ['message' => 'お知らせ']]);
        }

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertSessionHasNoErrors();

        // 本人に届いたものだけが消え、ほかの人のお知らせは残る
        $this->assertSame([$other->id], DB::table('notifications')->pluck('notifiable_id')->all());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }

    public function test_google_user_can_delete_account_by_typing_the_words(): void
    {
        $user = User::factory()->create(['social_id' => 'google-1']);

        $this->actingAs($user)->get('/profile')
            ->assertInertia(fn ($page) => $page->where('usesGoogle', true));

        $this->delete('/profile', ['confirmation' => 'はい'])->assertSessionHasErrors('confirmation');
        $this->assertNotNull($user->fresh());

        $this->delete('/profile', ['confirmation' => '退会する'])->assertSessionHasNoErrors()->assertRedirect('/');
        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_user_without_google_cannot_delete_account_by_typing_the_words(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->delete('/profile', ['confirmation' => '退会する'])->assertSessionHasErrors('password');

        $this->assertNotNull($user->fresh());
    }
}
