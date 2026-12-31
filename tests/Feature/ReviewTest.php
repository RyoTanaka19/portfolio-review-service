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

    public function test_update_is_notified_only_when_something_changed(): void
    {
        $review = Review::create(['user_id' => $this->reviewer->id, 'portfolio_id' => $this->portfolio->id, 'rating' => 4, ...$this->input()]);
        $update = fn (array $input) => $this->actingAs($this->reviewer)->putJson("{$this->url()}/{$review->id}", $input)->assertOk();
        $messages = fn () => Notification::sent($this->owner, ReviewUpdated::class)->map(fn ($n) => $n->toDatabase($this->owner)['message'])->all();

        $update($this->input()); // 何も変えていない
        $this->assertSame([], $messages());

        $update($this->input(5)); // 点数だけ
        $this->assertSame(["{$this->reviewer->name}さんがレビューの評価を変更しました"], $messages());

        $update([...$this->input(5), 'comment' => '速いです']);
        $this->assertSame("{$this->reviewer->name}さんがレビューを更新しました", $messages()[1]);
        $data = Notification::sent($this->owner, ReviewUpdated::class)->last()->toDatabase($this->owner);
        $this->assertSame(['使いやすいです', '速いです'], [$data['old_comment'], $data['comment']]);
    }

    public function test_owner_is_not_notified_about_own_old_review(): void
    {
        // 自分の作品にレビューできたころの記録
        $review = Review::create(['user_id' => $this->owner->id, 'portfolio_id' => $this->portfolio->id, 'rating' => 4, ...$this->input()]);
        $this->actingAs($this->owner);

        $this->putJson("{$this->url()}/{$review->id}", $this->input(5))->assertOk();
        $this->postJson("/reviews/{$review->id}/check")->assertOk()->assertJson(['checked' => true]);

        Notification::assertNothingSent();
    }

    public function test_mistakes_are_explained(): void
    {
        $this->app->setLocale('ja');
        $this->actingAs($this->reviewer);

        $this->postJson($this->url(), ['comment' => str_repeat('あ', 1001), 'technical' => 9])
            ->assertUnprocessable()
            ->assertJsonPath('errors.comment.0', 'コメント は 1000 文字以下で入力してください。')
            ->assertJsonPath('errors.technical.0', '技術力 は 1 から 5 の間で入力してください。');
        $this->postJson($this->url(), ['comment' => '点数なし'])
            ->assertUnprocessable()->assertJsonPath('errors.general.0', 'いずれかの評価を入力してください');
        $this->assertDatabaseCount('reviews', 0);

        // 評価した項目だけを送っても、レビューできる
        $id = $this->postJson($this->url(), ['technical' => 5])->assertOk()->json('review.id');
        $this->putJson($this->url()."/{$id}", ['technical' => 9])->assertUnprocessable();
        $this->assertDatabaseHas('reviews', ['id' => $id, 'technical' => 5, 'rating' => 5]);
    }

    public function test_internal_error_is_not_shown(): void
    {
        Review::creating(fn () => throw new \RuntimeException('内部の情報'));

        $response = $this->actingAs($this->reviewer)->postJson($this->url(), $this->input())->assertServerError();

        $this->assertSame(['success' => false, 'message' => 'レビュー作成に失敗しました。'], $response->json());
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
