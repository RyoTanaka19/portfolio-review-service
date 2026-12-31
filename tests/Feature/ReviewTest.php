<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ReviewChecked;
use App\Notifications\ReviewCreated;
use App\Notifications\ReviewUpdated;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * レビューの決まり
 */
class ReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $reviewer;

    private Portfolio $portfolio;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        [$this->owner, $this->reviewer] = User::factory()->count(2)->create();
        $this->portfolio = Portfolio::create([
            'user_id' => $this->owner->id,
            'title' => '読書メモ',
            'description' => '本の感想を残すサービス',
            'service_url' => 'http://127.0.0.1:1/', // 外のサイトにつながない
        ]);
    }

    private function input(int $score = 4): array
    {
        return ['comment' => '使いやすいです', 'technical' => $score, 'usability' => $score, 'design' => null, 'user_focus' => null];
    }

    private function url(): string
    {
        return "/portfolio/{$this->portfolio->id}/reviews";
    }

    public function test_other_user_can_review_and_owner_is_notified(): void
    {
        $this->actingAs($this->reviewer)->postJson($this->url(), $this->input())
            ->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('reviews', ['user_id' => $this->reviewer->id, 'rating' => 4]);
        Notification::assertSentTo($this->owner, ReviewCreated::class);
        Notification::assertNotSentTo($this->reviewer, ReviewCreated::class);
    }

    public function test_owner_cannot_review_own_portfolio(): void
    {
        $this->actingAs($this->owner)->postJson($this->url(), $this->input(5))
            ->assertForbidden()->assertJson(['message' => '自分の作品にはレビューできません']);

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_user_can_review_only_once_but_can_edit(): void
    {
        $this->actingAs($this->reviewer);
        $id = $this->postJson($this->url(), $this->input(4))->assertOk()->json('review.id');

        $this->postJson($this->url(), $this->input(5))->assertStatus(409);
        $this->assertDatabaseCount('reviews', 1);

        $this->putJson($this->url()."/{$id}", $this->input(2))->assertOk();
        $this->assertDatabaseHas('reviews', ['id' => $id, 'rating' => 2]);
        Notification::assertSentTo($this->owner, ReviewUpdated::class);
        Notification::assertNotSentTo($this->reviewer, ReviewUpdated::class);

        // 削除したあとは、もう一度レビューできる
        $this->deleteJson($this->url()."/{$id}")->assertOk();
        $this->postJson($this->url(), $this->input(3))->assertOk();
    }

    public function test_database_rejects_second_review(): void
    {
        $data = ['user_id' => $this->reviewer->id, 'portfolio_id' => $this->portfolio->id, 'rating' => 5];
        Review::create($data);

        $this->expectException(UniqueConstraintViolationException::class);
        Review::create($data);
    }

    public function test_only_owner_can_check_review(): void
    {
        $review = Review::create(['user_id' => $this->reviewer->id, 'portfolio_id' => $this->portfolio->id, 'rating' => 4, 'comment' => '良いです']);

        foreach ([$this->reviewer, User::factory()->create()] as $user) {
            $this->actingAs($user)->postJson("/reviews/{$review->id}/check")->assertForbidden();
        }
        $this->assertFalse((bool) $review->fresh()->checked);

        $this->actingAs($this->owner)->postJson("/reviews/{$review->id}/check")->assertOk()->assertJson(['checked' => true]);
        Notification::assertSentTo($this->reviewer, ReviewChecked::class);
    }
}
