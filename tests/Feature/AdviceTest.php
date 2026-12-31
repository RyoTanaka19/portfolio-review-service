<?php

namespace Tests\Feature;

use App\Models\Advice;
use App\Models\User;
use App\Services\AIAdviceException;
use App\Services\AIAdviceService;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * AI相談（本物の AI は呼ばず、偽の返事で確かめる）
 */
class AdviceTest extends TestCase
{
    use RefreshDatabase;

    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.key' => 'test-key', 'services.anthropic.model' => 'claude-sonnet-5-6']);
        $this->travelTo('2026-12-31 12:00:00');
    }

    private function input(array $override = []): array
    {
        return array_merge([
            'service_name' => '読書メモ',
            'description' => '読んだ本の感想を残すサービス',
            'target_users' => '学生',
            'service_issues' => '使い続けてもらえない',
        ], $override);
    }

    private function fakeAi(Response ...$responses): void
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));
        $this->app->instance(AIAdviceService::class, new AIAdviceService(new HttpClient(['handler' => $stack, 'http_errors' => false])));
    }

    private function reply(array $content, string $stopReason = 'end_turn'): Response
    {
        return new Response(200, ['Content-Type' => 'application/json'], json_encode([
            'id' => 'msg_test', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-sonnet-5-6',
            'content' => $content, 'stop_reason' => $stopReason, 'stop_sequence' => null,
            'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
        ]));
    }

    private function ok(): Response
    {
        return $this->reply([
            ['type' => 'thinking', 'thinking' => '', 'signature' => 'x'],
            ['type' => 'text', 'text' => 'まず通知を付けましょう。'],
        ]);
    }

    public function test_advice_is_saved_and_remaining_is_returned(): void
    {
        $this->fakeAi($this->ok());
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/advices', $this->input())
            ->assertOk()->assertJson(['advice' => 'まず通知を付けましょう。', 'remaining' => 2]);

        $this->assertDatabaseHas('advices', ['user_id' => $user->id, 'ai_advice' => 'まず通知を付けましょう。']);
        $body = json_decode((string) $this->sent[0]['request']->getBody(), true);
        $this->assertSame('claude-sonnet-5-6', $body['model']);
        $this->assertSame('medium', $body['output_config']['effort']);
        $this->assertStringContainsString('使い続けてもらえない', $body['messages'][0]['content']);
    }

    public function test_failures_are_not_saved_nor_counted(): void
    {
        $this->fakeAi(
            new Response(529, ['Content-Type' => 'application/json'], '{"type":"error","error":{"type":"overloaded_error","message":"x"}}'),
            new Response(401, ['Content-Type' => 'application/json'], '{"type":"error","error":{"type":"authentication_error","message":"x"}}'),
            $this->reply([], 'refusal'),
            $this->reply([], 'max_tokens'),
        );
        $user = User::factory()->create();

        foreach (range(1, 4) as $_) {
            $this->actingAs($user)->postJson('/advices', $this->input())->assertStatus(503)
                ->assertJson(['error' => 'うまく答えられませんでした。時間をおいて、もう一度お試しください。', 'remaining' => 3]);
        }
        $this->assertCount(4, $this->sent);
        $this->assertDatabaseCount('advices', 0);
    }

    public function test_missing_key_fails_without_calling_ai(): void
    {
        config(['services.anthropic.key' => null]);
        $this->fakeAi();
        $this->expectException(AIAdviceException::class);
        app(AIAdviceService::class)->generateAdvice($this->input());
    }

    public function test_user_limit_is_three_even_if_history_is_deleted_and_resets_at_midnight_in_japan(): void
    {
        $this->fakeAi($this->ok(), $this->ok(), $this->ok(), $this->ok());
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach ([2, 1, 0] as $remaining) {
            $this->postJson('/advices', $this->input())->assertOk()->assertJson(['remaining' => $remaining]);
        }
        $this->deleteJson('/advices/'.Advice::first()->id)->assertOk();

        $this->postJson('/advices', $this->input())->assertStatus(429)
            ->assertJson(['error' => '今日の回数の上限になりました。明日またお試しください。']);
        $this->assertCount(3, $this->sent);

        $this->travelTo('2026-12-31 14:59:00'); // 日本時間 23:59
        $this->postJson('/advices', $this->input())->assertStatus(429);
        $this->travelTo('2026-12-31 15:01:00'); // 日本時間 0:01
        $this->postJson('/advices', $this->input())->assertOk()->assertJson(['remaining' => 2]);
    }

    public function test_total_limit_applies_to_everyone(): void
    {
        config(['services.anthropic.daily_limit_total' => 2]);
        $this->fakeAi($this->ok(), $this->ok());
        [$a, $b, $c] = User::factory()->count(3)->create();

        $this->actingAs($a)->postJson('/advices', $this->input())->assertOk();
        $this->actingAs($b)->postJson('/advices', $this->input())->assertOk()->assertJson(['remaining' => 0]);
        $this->actingAs($c)->postJson('/advices', $this->input())->assertStatus(429);
        $this->assertCount(2, $this->sent);

        // 全体の上限で断られた分は、本人の回数に数えない
        config(['services.anthropic.daily_limit_total' => 30]);
        $this->actingAs($c)->get('/advices/create')->assertInertia(fn ($page) => $page->where('remaining', 3));
    }

    public function test_too_long_input_is_rejected_without_calling_ai(): void
    {
        $this->fakeAi($this->ok());
        $user = User::factory()->create();
        $limits = ['service_name' => 100, 'description' => 1000, 'target_users' => 200, 'service_issues' => 1000];

        $tooLong = array_map(fn ($max) => str_repeat('あ', $max + 1), $limits);
        $this->actingAs($user)->postJson('/advices', $tooLong)->assertStatus(422)
            ->assertJsonStructure(['errors' => array_keys($limits)]);
        $this->assertCount(0, $this->sent);

        $justFits = array_map(fn ($max) => str_repeat('あ', $max), $limits);
        $this->postJson('/advices', $justFits)->assertOk()->assertJson(['remaining' => 2]);
    }

    public function test_guest_cannot_use_it(): void
    {
        $this->postJson('/advices', $this->input())->assertUnauthorized();
    }
}
