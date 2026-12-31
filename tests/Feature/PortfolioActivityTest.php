<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\Access;
use App\Models\Portfolio;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ReviewCreated;
use App\Services\SiteChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * 作品へのランキング・お気に入り・お知らせ・アクセス数
 */
class PortfolioActivityTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $visitor;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->visitor] = User::factory()->count(2)->create();
        $this->mock(SiteChecker::class)->shouldReceive('isGone')->andReturn(false); // 外のサイトにつながない
    }

    private function portfolio(string $title = '読書メモ'): Portfolio
    {
        return Portfolio::create(['user_id' => $this->owner->id, 'title' => $title, 'description' => '説明', 'service_url' => 'https://example.com/']);
    }

    private function review(Portfolio $portfolio, array $scores): Review
    {
        return Review::create(['user_id' => User::factory()->create()->id, 'portfolio_id' => $portfolio->id, ...$scores]);
    }

    private function rankingTitles(string $type): array
    {
        return collect($this->get("/review/rankings/{$type}")->assertOk()->viewData('page')['props']['portfolios'])->pluck('title')->all();
    }

    public function test_ranking_is_ordered_by_average_score(): void
    {
        $low = $this->portfolio('低い');
        $high = $this->portfolio('高い');
        $this->portfolio('レビューなし');

        foreach ([1, 5] as $score) { // 平均3
            $this->review($low, ['rating' => $score, 'technical' => $score, 'usability' => $score, 'design' => $score, 'user_focus' => $score]);
        }
        $this->review($high, ['rating' => 4, 'technical' => 4, 'usability' => 4, 'design' => 4, 'user_focus' => 4]);

        $this->get('/review/rankings/total')->assertInertia(fn ($page) => $page
            ->where('portfolios.0.review_count', 1)->where('portfolios.1.review_count', 2));

        foreach (['total', 'technical', 'usability', 'design', 'user-focus'] as $type) {
            $this->assertSame(['高い', '低い'], $this->rankingTitles($type), $type);
        }
    }

    public function test_portfolio_without_score_is_not_ranked(): void
    {
        $this->review($this->portfolio('技術力の評価なし'), ['rating' => 3, 'design' => 3]);
        $this->review($this->portfolio('技術力5'), ['rating' => 5, 'technical' => 5]);

        $this->assertSame(['技術力5'], $this->rankingTitles('technical'));
        $this->assertSame(['技術力の評価なし'], $this->rankingTitles('design'));
        $this->assertSame(['技術力5', '技術力の評価なし'], $this->rankingTitles('total'));
    }

    public function test_bookmark_can_be_added_once_and_removed(): void
    {
        $url = "/portfolios/{$this->portfolio()->id}/bookmark";
        $this->postJson($url)->assertUnauthorized();

        $this->actingAs($this->visitor);
        $this->postJson($url)->assertOk()->assertJsonPath('message', 'お気に入りに追加しました');
        $this->postJson($url)->assertOk(); // 2回押しても1件
        $this->assertDatabaseCount('bookmarks', 1);
        $this->get('/bookmarks')->assertOk()->assertInertia(fn ($page) => $page->has('portfolios', 1));

        // ほかの人のお気に入りには出ない・消えない
        $this->actingAs($this->owner)->get('/bookmarks')->assertInertia(fn ($page) => $page->has('portfolios', 0));
        $this->deleteJson($url)->assertOk();
        $this->assertDatabaseCount('bookmarks', 1);

        $this->actingAs($this->visitor)->deleteJson($url)->assertOk()->assertJsonPath('message', 'お気に入りから外しました');
        $this->assertDatabaseCount('bookmarks', 0);
    }

    public function test_only_own_notification_can_be_read(): void
    {
        $review = $this->review($this->portfolio(), ['rating' => 4, 'comment' => '使いやすいです']);
        $this->owner->notify(new ReviewCreated($review));
        $id = $this->owner->notifications()->sole()->id;

        $this->actingAs($this->visitor)->getJson('/notifications/latest')->assertOk()->assertJsonCount(0, 'notifications');
        $this->patchJson("/notifications/{$id}/read")->assertNotFound();
        $this->assertNull($this->owner->notifications()->sole()->read_at);

        $this->actingAs($this->owner)->getJson('/notifications/latest')->assertOk()
            ->assertJsonCount(1, 'notifications')->assertJsonPath('notifications.0.comment', '使いやすいです');
        $this->patchJson("/notifications/{$id}/read")->assertOk();
        $this->actingAs($this->owner->fresh())->getJson('/notifications/latest')->assertJsonPath('unread', 0)->assertJsonCount(1, 'notifications'); // 読んでも残る
    }

    public function test_history_shows_ten_per_page_and_can_be_read_at_once(): void
    {
        $portfolio = $this->portfolio();
        $review = $this->review($portfolio, ['rating' => 4, 'comment' => null]);
        foreach (range(1, 12) as $i) {
            $this->owner->notify(new ReviewCreated($review));
        }
        $this->visitor->notify(new ReviewCreated($review));

        $this->get('/notifications')->assertRedirect('/login');
        $this->actingAs($this->owner)->get('/notifications')->assertOk()->assertInertia(fn ($page) => $page
            ->has('notifications', 10)->where('unread', 12)
            ->where('notifications.0.message', "{$review->user->name}さんから評価が届きました")
            ->where('notifications.0.portfolio_title', $portfolio->title)
            ->where('notifications.0.url', "/portfolio/{$portfolio->id}#reviews"));
        $this->get('/notifications?page=2')->assertInertia(fn ($page) => $page->has('notifications', 2));
        $this->get('/notifications?page=9')->assertRedirect('/notifications?page=2'); // ないページは、最後のページへ

        $this->patchJson('/notifications/read-all')->assertOk();
        $this->assertSame([0, 1], [$this->owner->unreadNotifications()->count(), $this->visitor->unreadNotifications()->count()]);

        // 作品が削除されたら、押せないようにして理由を出す
        $portfolio->delete();
        $this->get('/notifications')->assertInertia(fn ($page) => $page
            ->where('notifications.0.url', null)->where('notifications.0.gone', 'この作品は削除されました'));
    }

    public function test_old_notifications_are_shown_in_the_new_form(): void
    {
        $review = $this->review($this->portfolio(), ['rating' => 4, 'comment' => '後']);
        $save = fn (array $data) => $this->owner->notifications()->create(['id' => Str::uuid(), 'type' => 'old', 'data' => $data]);
        $first = fn () => $this->actingAs($this->owner)->getJson('/notifications/latest')->json('notifications.0');

        $save(['review_id' => $review->id, 'message' => '見本さんがレビューを更新しました。以前の内容: 前 → 現在の内容: 後', 'comment' => '後']);
        $this->assertSame(['見本さんがレビューを更新しました', '前', '後'], [$first()['message'], $first()['old_comment'], $first()['comment']]);
        $this->assertSame("/portfolio/{$review->portfolio_id}#reviews", $first()['url']); // 作品の番号がなくても、レビューから分かる

        $review->delete();
        $this->assertSame([null, 'このレビューは削除されました', null, null], [$first()['url'], $first()['gone'], $first()['comment'], $first()['old_comment']]);
    }

    public function test_home_shows_own_numbers_and_works_waiting_for_review(): void
    {
        $this->get('/')->assertInertia(fn ($page) => $page->missing('stats')->missing('phpVersion')->missing('laravelVersion'));

        $mine = $this->portfolio();
        $this->review($mine, ['rating' => 4, 'comment' => null]);
        $mine->reviews()->create(['user_id' => $this->owner->id, 'rating' => 5]); // 昔の、自分で書いたレビュー
        $other = fn (array $data = []) => tap($this->portfolio())->update(['user_id' => $this->visitor->id] + $data);
        $waiting = $other();
        $other(['service_closed' => true]);
        $reviewed = $other();
        $this->review($reviewed, ['rating' => 3, 'comment' => null]);

        $this->actingAs($this->owner)->get('/')->assertInertia(fn ($page) => $page
            ->where('stats', ['portfolios' => 1, 'reviews' => 1, 'unread' => 0])
            ->has('waiting', 1)->where('waiting.0.id', $waiting->id)
            ->has('latest', 3)->where('latest.0.id', $reviewed->id));
    }

    public function test_access_is_counted_once_a_day_per_user(): void
    {
        $portfolio = $this->portfolio();
        $visit = fn (User $user) => $this->actingAs($user)->get("/portfolio/{$portfolio->id}/visit")->assertRedirect('https://example.com/');

        $visit($this->visitor);
        $visit($this->visitor);
        $this->assertDatabaseCount('accesses', 1);

        $visit($this->owner);
        $this->assertDatabaseCount('accesses', 2);

        $this->travel(1)->days();
        $visit($this->visitor);
        $this->assertDatabaseCount('accesses', 3);

        $this->get("/portfolio/{$portfolio->id}/accesses")->assertForbidden(); // 投稿者のほかは見られない
        $counts = $this->actingAs($this->owner)->get("/portfolio/{$portfolio->id}/accesses")->assertOk()->viewData('page')['props']['accessData'];
        $this->assertSame([1, 1], collect($counts)->pluck('count')->all()); // 投稿者本人の分は数えない
    }

    public function test_owner_is_not_counted_in_any_number(): void
    {
        $portfolio = $this->portfolio();
        $tag = Tag::create(['name' => '見本の技術', 'type' => 'user']);
        $props = fn () => $this->actingAs($this->owner)->get("/portfolio/{$portfolio->id}/accesses")->assertOk()->viewData('page')['props'];
        $visit = function (User $user) use ($portfolio, $tag) {
            $user->tags()->attach($tag);
            Access::create(['portfolio_id' => $portfolio->id, 'user_id' => $user->id, 'accessed_at' => now('Asia/Tokyo')->toDateString()]);
        };

        $visit($this->owner);
        $this->assertSame([[], 0, 0], [$props()['accessData'], $props()['totalUsers'], count($props()['tagAccessData'])]);

        $visit($this->visitor);
        $this->assertSame([1, 1, 1], [$props()['accessData'][0]['count'], $props()['totalUsers'], $props()['tagAccessData'][0]['user_count']]);
        $this->assertDatabaseCount('accesses', 2); // 記録は残す
    }

    public function test_days_without_access_are_shown_as_zero_and_same_person_is_counted_once(): void
    {
        $portfolio = $this->portfolio();
        $props = fn () => $this->actingAs($this->owner)->get("/portfolio/{$portfolio->id}/accesses")->assertOk()->viewData('page')['props'];
        $this->assertSame([[], 0], [$props()['accessData'], $props()['totalUsers']]);

        foreach (['2026-12-30', '2027-01-02'] as $day) {
            Access::create(['portfolio_id' => $portfolio->id, 'user_id' => $this->visitor->id, 'accessed_at' => $day]);
        }
        $this->travelTo(Carbon::parse('2027-01-03 00:01', 'Asia/Tokyo'));

        $this->assertSame(
            ['2026-12-30' => 1, '2026-12-31' => 0, '2027-01-01' => 0, '2027-01-02' => 1, '2027-01-03' => 0],
            collect($props()['accessData'])->pluck('count', 'accessed_at')->all(),
        );
        $this->assertSame(1, $props()['totalUsers']);
    }

    public function test_access_date_changes_at_midnight_in_japan(): void
    {
        $portfolio = $this->portfolio();
        $this->actingAs($this->visitor);

        foreach (['2027-01-01 23:59', '2027-01-02 00:01', '2027-01-02 23:59'] as $time) {
            $this->travelTo(Carbon::parse($time, 'Asia/Tokyo'));
            $this->get("/portfolio/{$portfolio->id}/visit")->assertRedirect('https://example.com/');
        }

        $this->assertSame(['2027-01-01', '2027-01-02'], Access::orderBy('accessed_at')->pluck('accessed_at')->all());
    }
}
