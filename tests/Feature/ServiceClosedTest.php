<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\Tag;
use App\Models\User;
use App\Services\SiteChecker;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * 公開を終了した作品と、サイトを開けないときのお詫びの画面（外のサイトにはつながない）
 */
class ServiceClosedTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Portfolio $portfolio;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Tag::create(['name' => 'PHP']);
        $this->owner = User::factory()->create();
        $this->portfolio = Portfolio::create(['user_id' => $this->owner->id, 'title' => '読書メモ', 'description' => '説明',
            'service_url' => 'https://example.com/', 'image_url' => 'https://example.com/old.png']);

        // ホスト名の調べ先だけを差し替える
        $this->app->bind(SiteChecker::class, fn () => new class extends SiteChecker
        {
            protected function resolve(string $host): array
            {
                return match ($host) {
                    'example.com' => ['93.184.216.34'],
                    'internal.example.com' => ['10.0.0.5'],
                    default => [],
                };
            }

            protected function hasIpv6(string $host): bool
            {
                return $host === 'ipv6.example.com';
            }
        });
    }

    private function isGone(string $url = 'https://example.com/'): bool
    {
        Cache::flush();

        return $this->app->make(SiteChecker::class)->isGone($url);
    }

    private function connectionError(int $errno): callable
    {
        return function () use ($errno) {
            $e = new ConnectException('失敗', new Request('GET', 'https://example.com/'), null, ['errno' => $errno]);
            throw new ConnectionException($e->getMessage(), 0, $e);
        };
    }

    private function edit(array $input = []): void
    {
        $this->actingAs($this->owner)->put("/portfolios/{$this->portfolio->id}", ['title' => '読書メモ', 'description' => '説明',
            'service_url' => 'https://example.com/', 'tags' => ['PHP'], ...$input])->assertRedirect('/portfolios');
    }

    public function test_owner_can_mark_and_unmark_as_closed(): void
    {
        $this->edit(['service_closed' => '1']); // 公開を終了したサイトには、画像を探しに行かない
        $this->assertTrue($this->portfolio->fresh()->service_closed);
        $this->assertSame('https://example.com/old.png', $this->portfolio->fresh()->image_url);
        Http::assertNothingSent();

        $this->edit(); // 印を送らないときは、そのまま
        $this->assertTrue($this->portfolio->fresh()->service_closed);

        Http::fake(['*' => Http::response('')]);
        $this->edit(['service_closed' => '0']);
        $this->assertFalse($this->portfolio->fresh()->service_closed);

        $this->actingAs(User::factory()->create())->put("/portfolios/{$this->portfolio->id}", ['title' => '読書メモ', 'description' => '説明',
            'service_url' => 'https://example.com/', 'tags' => ['PHP'], 'service_closed' => '1'])->assertForbidden();
    }

    public function test_every_page_knows_it_is_closed(): void
    {
        $this->portfolio->update(['service_closed' => true]);
        $this->portfolio->reviews()->create(['user_id' => User::factory()->create()->id, 'rating' => 4]);
        $this->portfolio->bookmarks()->create(['user_id' => $this->owner->id]);
        $this->actingAs($this->owner);

        foreach (['/portfolios' => 'portfolios.data.0', '/portfolios/search?tag=' => 'portfolios.data.0', "/portfolio/{$this->portfolio->id}" => 'portfolio',
            "/portfolios/{$this->portfolio->id}/edit" => 'portfolio', '/bookmarks' => 'portfolios.0', "/profile/{$this->owner->id}" => 'portfolios.0',
            '/review/rankings/total' => 'portfolios.0'] as $page => $key) {
            $this->get($page)->assertOk()->assertInertia(fn ($inertia) => $inertia->where("{$key}.service_closed", true));
        }
    }

    public function test_apology_page_is_shown_when_closed(): void
    {
        $this->portfolio->update(['service_closed' => true]);

        $this->actingAs(User::factory()->create())->get("/portfolio/{$this->portfolio->id}/visit")->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portfolios/ServiceUnavailable')->where('portfolio.service_closed', true)->where('isOwner', false));
        Http::assertNothingSent();
        $this->assertDatabaseCount('accesses', 0);
    }

    public function test_apology_page_is_shown_when_owner_forgot_to_mark(): void
    {
        Http::fake(['*' => Http::response('', 404)]);
        $url = "/portfolio/{$this->portfolio->id}/visit";

        $this->actingAs(User::factory()->create())->get($url)->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portfolios/ServiceUnavailable')->where('portfolio.service_closed', false)->where('isOwner', false));
        $this->actingAs($this->owner)->get($url)->assertInertia(fn ($page) => $page->where('isOwner', true));
        Http::assertSentCount(1); // 続けて押しても、何度も見に行かない
        $this->assertDatabaseCount('accesses', 0);

        // サイトが直ったら、5分後には開けるようになる
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['*' => Http::response('')]);
        $this->travel(6)->minutes();
        $this->get($url)->assertRedirect('https://example.com/');
        $this->assertDatabaseCount('accesses', 1);
    }

    public function test_working_or_slow_site_is_not_judged_as_gone(): void
    {
        foreach ([200, 401, 403, 429, 500, 502, 503] as $status) {
            Http::swap(new \Illuminate\Http\Client\Factory);
            Http::fake(['*' => Http::response('', $status)]);
            $this->assertFalse($this->isGone(), (string) $status);
        }

        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['*' => $this->connectionError(CURLE_OPERATION_TIMEOUTED)]);
        $this->assertFalse($this->isGone());
        $this->assertFalse($this->isGone('https://ipv6.example.com/')); // 確かめられないときは、そのまま移る
    }

    public function test_clearly_dead_site_is_judged_as_gone(): void
    {
        Http::fake(['*' => Http::response('', 410)]);
        $this->assertTrue($this->isGone());
        $this->assertTrue($this->isGone('https://no-domain.example.com/'));

        foreach ([CURLE_COULDNT_CONNECT, CURLE_SSL_CONNECT_ERROR] as $errno) {
            Http::swap(new \Illuminate\Http\Client\Factory);
            Http::fake(['*' => $this->connectionError($errno)]);
            $this->assertTrue($this->isGone(), (string) $errno);
        }
    }

    public function test_internal_address_is_never_accessed(): void
    {
        Http::fake(['*' => Http::response('', 404)]);

        foreach (['https://internal.example.com/', 'http://example.com:8080/'] as $url) {
            $this->assertFalse($this->isGone($url));
        }
        Http::assertNothingSent();
    }
}
