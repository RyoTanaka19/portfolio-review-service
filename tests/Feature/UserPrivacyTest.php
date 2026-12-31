<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * メールアドレスと Google の ID が、ほかの人のページのデータに入らないこと
 */
class UserPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Portfolio $portfolio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['email' => 'owner@secret.example', 'social_id' => 'google-id-owner']);
        $reviewer = User::factory()->create(['email' => 'reviewer@secret.example', 'social_id' => 'google-id-reviewer']);

        $this->portfolio = Portfolio::create([
            'user_id' => $this->owner->id,
            'title' => '読書メモ',
            'description' => '本の感想を残すサービス',
            'service_url' => 'http://127.0.0.1:1/', // 外のサイトにつながない
        ]);
        Review::create([
            'user_id' => $reviewer->id,
            'portfolio_id' => $this->portfolio->id,
            'rating' => 5,
            'comment' => '使いやすいです',
            'technical' => 5,
            'usability' => 5,
            'design' => 5,
            'user_focus' => 5,
        ]);
    }

    private function assertNoPrivateData(string $url): void
    {
        $this->get($url)->assertOk()
            ->assertDontSee('secret.example')
            ->assertDontSee('google-id-');
    }

    public function test_guest_cannot_read_private_data(): void
    {
        $this->assertNoPrivateData('/portfolios');
        $this->assertNoPrivateData('/portfolios/search?user_name='.$this->owner->name);
        $this->assertNoPrivateData('/portfolio/'.$this->portfolio->id);
        $this->assertNoPrivateData('/review/rankings/total');
    }

    public function test_other_user_cannot_read_private_data(): void
    {
        $this->actingAs(User::factory()->create());

        $this->assertNoPrivateData('/portfolios');
        $this->assertNoPrivateData('/portfolio/'.$this->portfolio->id);
        $this->assertNoPrivateData('/profile/'.$this->owner->id);
    }

    public function test_owner_can_see_own_email(): void
    {
        $this->actingAs($this->owner);

        $this->get('/profile')->assertInertia(fn ($page) => $page
            ->where('user.email', 'owner@secret.example')->missing('user.social_id'));
        $this->get('/profile/'.$this->owner->id)->assertInertia(fn ($page) => $page
            ->where('user.email', 'owner@secret.example')->missing('user.social_id'));
        $this->patchJson('/profile', ['name' => '名前', 'email' => 'owner@secret.example'])
            ->assertOk()->assertJsonPath('user.email', 'owner@secret.example')->assertJsonMissingPath('user.social_id');
    }
}
