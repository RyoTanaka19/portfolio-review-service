<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\Review;
use App\Models\ReviewSummary;
use App\Models\User;
use App\Services\ReviewSummaryService;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * AIレビュー分析（本物の AI は呼ばず、偽の返事で確かめる）
 */
class ReviewSummaryTest extends TestCase
{
    use RefreshDatabase;

    private const SUMMARY = [
        'strengths' => [['item' => '技術力', 'detail' => '動きが速いという声があります。']],
        'weaknesses' => [['item' => 'デザイン性', 'detail' => '文字が小さいという声があります。']],
        'improvements' => [['title' => '文字の大きさ', 'detail' => '本文を大きくしましょう。']],
        'advice' => [['title' => '見た目を先に直す', 'detail' => '中身は良いので、見た目を優先しましょう。']],
    ];

    private const DONE_TODAY = '本日の分析は終わりました。明日もう一度分析できます。';

    private const LIMIT = '本日使える回数の上限になりました。明日またお試しください。';

    private array $sent = [];

    private User $owner;

    private Portfolio $portfolio;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.key' => 'test-key', 'services.anthropic.model' => 'claude-sonnet-5-6']);
        $this->travelTo('2026-12-31 12:00:00');
        $this->owner = User::factory()->create(['name' => '作者の名前']);
        $this->portfolio = $this->portfolio($this->owner);
    }

    private function portfolio(User $owner): Portfolio
    {
        return Portfolio::create([
            'user_id' => $owner->id, 'title' => '読書メモ', 'description' => '感想を残すサービス', 'service_url' => 'https://example.com/',
        ]);
    }

    private function review(array $values = [], ?Portfolio $portfolio = null): Review
    {
        return Review::create([
            'user_id' => User::factory()->create(['name' => '評価者の名前'])->id,
            'portfolio_id' => ($portfolio ?? $this->portfolio)->id, 'rating' => 4, 'technical' => 4, ...$values,
        ]);
    }

    private function url(?Portfolio $portfolio = null): string
    {
        return '/portfolio/'.($portfolio ?? $this->portfolio)->id.'/review-summary';
    }

    private function fakeAi(Response ...$responses): void
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));
        $this->app->instance(ReviewSummaryService::class, new ReviewSummaryService(new HttpClient(['handler' => $stack, 'http_errors' => false])));
    }

    private function reply(string $text, string $stopReason = 'end_turn'): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_test', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-sonnet-5-6',
            'content' => [['type' => 'thinking', 'thinking' => '', 'signature' => 'x'], ['type' => 'text', 'text' => $text]],
            'stop_reason' => $stopReason, 'stop_sequence' => null,
            'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
        ]));
    }

    private function ok(): Response
    {
        return $this->reply(json_encode(self::SUMMARY));
    }

    public function test_owner_gets_a_summary_made_from_scores_and_comments(): void
    {
        $this->fakeAi($this->ok());
        $this->review(['technical' => 5, 'design' => 4, 'comment' => '動きが速い']);
        $this->review(['technical' => 4, 'design' => null, 'comment' => '文字が小さい']);

        $this->actingAs($this->owner)->postJson($this->url())->assertOk()->assertJson([
            'summary' => [...self::SUMMARY, 'review_count' => 2],
            'outdated' => false, 'limit_message' => self::DONE_TODAY,
        ])
            // 評価しなかった人は、0点にせず除いて計算する
            ->assertJsonPath('summary.scores.technical', ['average' => 4.5, 'count' => 2])
            ->assertJsonPath('summary.scores.design.average', 4)->assertJsonPath('summary.scores.design.count', 1)
            ->assertJsonPath('summary.scores.usability', ['average' => null, 'count' => 0]);

        $body = json_decode((string) $this->sent[0]['request']->getBody(), true);
        $this->assertSame('claude-sonnet-5-6', $body['model']);
        $this->assertSame('json_schema', $body['output_config']['format']['type']);
        foreach (['読書メモ', '動きが速い', '文字が小さい'] as $text) {
            $this->assertStringContainsString($text, $body['messages'][0]['content']);
        }
        foreach (['作者の名前', '評価者の名前', $this->owner->email] as $personal) {
            $this->assertStringNotContainsString($personal, $body['messages'][0]['content']); // だれの情報かは送らない
        }

        // 開き直しても見られる
        $this->get("/portfolio/{$this->portfolio->id}")
            ->assertInertia(fn ($page) => $page->where('reviewSummary.summary.advice.0.title', '見た目を先に直す'));
    }

    public function test_only_the_owner_can_make_or_see_it(): void
    {
        $this->fakeAi($this->ok());
        $this->review();
        $page = "/portfolio/{$this->portfolio->id}";

        $this->postJson($this->url())->assertUnauthorized();
        $this->get($page)->assertInertia(fn ($page) => $page->where('reviewSummary', null));
        $this->actingAs($this->owner)->postJson($this->url())->assertOk();

        $this->actingAs(User::factory()->create())->postJson($this->url())->assertForbidden();
        $this->get($page)->assertInertia(fn ($page) => $page->where('reviewSummary', null)->missing('portfolio.review_summary'));
        $this->assertCount(1, $this->sent);
    }

    public function test_it_needs_a_review_and_is_remade_only_when_reviews_change(): void
    {
        $this->fakeAi($this->ok(), $this->ok());
        $this->actingAs($this->owner)->postJson($this->url())->assertStatus(422);

        $review = $this->review(['comment' => '良い']);
        $this->postJson($this->url())->assertOk();
        $this->postJson($this->url())->assertStatus(409); // 変わっていないので AI を呼ばない
        $this->assertCount(1, $this->sent);

        $this->travel(1)->days();
        $review->update(['comment' => 'とても良い']);
        $this->get("/portfolio/{$this->portfolio->id}")->assertInertia(fn ($page) => $page->where('reviewSummary.outdated', true));
        $this->postJson($this->url())->assertOk()->assertJson(['outdated' => false]);
        $this->assertDatabaseCount('review_summaries', 1); // 上書きする
    }

    public function test_failures_are_not_saved_nor_counted(): void
    {
        $this->fakeAi(
            new Response(529, ['Content-Type' => 'application/json'], '{"type":"error","error":{"type":"overloaded_error","message":"x"}}'),
            new Response(401, ['Content-Type' => 'application/json'], '{"type":"error","error":{"type":"authentication_error","message":"x"}}'),
            $this->reply('', 'refusal'),
            $this->reply('{"strengths":[', 'max_tokens'),
            $this->reply('{"strengths":[]}', 'schema_enforcement_failed'),
            $this->reply('まとめです'),
        );
        $this->review();

        foreach (range(1, 6) as $_) {
            $this->actingAs($this->owner)->postJson($this->url())->assertStatus(503)
                ->assertJson(['error' => 'うまく分析できませんでした。時間をおいて、もう一度お試しください。']);
        }
        $this->get("/portfolio/{$this->portfolio->id}")->assertInertia(fn ($page) => $page->where('reviewSummary.limit_message', null));
        config(['services.anthropic.key' => null]); // キーがないときは、AI を呼ばずに失敗する
        $this->postJson($this->url())->assertStatus(503);

        $this->assertCount(6, $this->sent);
        $this->assertDatabaseCount('review_summaries', 0);
    }

    public function test_a_portfolio_can_be_analyzed_once_a_day_in_japan(): void
    {
        $this->fakeAi($this->ok(), $this->ok(), $this->ok());
        $this->review();
        $this->actingAs($this->owner)->postJson($this->url())->assertOk()->assertJson(['limit_message' => self::DONE_TODAY]);

        // 同じ日は、レビューが増えても分析し直せない。ほかの作品は分析できる
        $this->review();
        $this->postJson($this->url())->assertStatus(429)->assertJson(['error' => self::DONE_TODAY]);
        $other = $this->portfolio($this->owner);
        $this->review([], $other);
        $this->postJson($this->url($other))->assertOk();
        $this->assertCount(2, $this->sent);

        $this->travelTo('2026-12-31 14:59:00'); // 日本時間 23:59
        $this->postJson($this->url())->assertStatus(429);
        $this->travelTo('2026-12-31 15:01:00'); // 日本時間 0:01
        $this->postJson($this->url())->assertOk();
    }

    public function test_user_limit_is_three_a_day(): void
    {
        $this->fakeAi($this->ok(), $this->ok(), $this->ok());
        $this->actingAs($this->owner);

        foreach ([200, 200, 200, 429] as $status) {
            $portfolio = $this->portfolio($this->owner);
            $this->review([], $portfolio);
            $response = $this->postJson($this->url($portfolio))->assertStatus($status);
        }
        $response->assertJson(['error' => self::LIMIT]);
        $this->assertCount(3, $this->sent);
    }

    public function test_total_limit_applies_to_everyone(): void
    {
        config(['services.anthropic.daily_limit_total' => 1]);
        $this->fakeAi($this->ok(), $this->ok());
        $this->review();
        $this->actingAs($this->owner)->postJson($this->url())->assertOk();

        $other = User::factory()->create();
        $portfolio = $this->portfolio($other);
        $this->review([], $portfolio);
        $this->actingAs($other)->postJson($this->url($portfolio))->assertStatus(429)->assertJson(['error' => self::LIMIT]);
        $this->assertCount(1, $this->sent);

        // 全体の上限で断られた分は、作品や本人の回数に数えない
        config(['services.anthropic.daily_limit_total' => 30]);
        $this->postJson($this->url($portfolio))->assertOk();
    }

    public function test_it_is_deleted_with_the_portfolio(): void
    {
        $this->fakeAi($this->ok());
        $this->review();
        $this->actingAs($this->owner)->postJson($this->url())->assertOk();

        $this->portfolio->delete();
        $this->assertSame(0, ReviewSummary::count());
    }
}
