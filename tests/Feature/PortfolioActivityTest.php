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

        $this->actingAs($this->visitor)->getJson('/notifications')->assertOk()->assertJsonCount(0, 'notifications');
        $this->patchJson("/notifications/{$id}/read")->assertNotFound();
        $this->assertNull($this->owner->notifications()->sole()->read_at);

        $this->actingAs($this->owner)->getJson('/notifications')->assertOk()
            ->assertJsonCount(1, 'notifications')->assertJsonPath('notifications.0.data.comment', '使いやすいです');
        $this->patchJson("/notifications/{$id}/read")->assertOk();
        $this->actingAs($this->owner->fresh())->getJson('/notifications')->assertJsonCount(0, 'notifications');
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
