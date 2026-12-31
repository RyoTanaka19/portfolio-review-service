<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\Tag;
use App\Models\User;
use App\Services\OgImageFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * OGP画像の取得と保存（外のサイトにはつながない）
 */
class OgImageTest extends TestCase
{
    use RefreshDatabase;

    private const HTML = '<html><head><meta content="/img/og.png?a=1&amp;b=2" property="og:image"></head></html>';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Tag::create(['name' => 'PHP']);

        // ホスト名の調べ先だけを差し替える
        $this->app->bind(OgImageFetcher::class, fn () => new class extends OgImageFetcher
        {
            protected function resolve(string $host): array
            {
                return match ($host) {
                    'example.com', 'other.example.com' => ['93.184.216.34'],
                    'internal.example.com' => ['10.0.0.5'],
                    'mixed.example.com' => ['93.184.216.34', '127.0.0.1'],
                    default => parent::resolve($host),
                };
            }
        });
    }

    private function fetch(string $url): ?string
    {
        return $this->app->make(OgImageFetcher::class)->fetch($url);
    }

    private function input(string $url = 'https://example.com/app/'): array
    {
        return ['title' => '読書メモ', 'description' => '本の感想を残す', 'service_url' => $url, 'tags' => ['PHP']];
    }

    public function test_image_is_saved_when_posting_and_list_does_not_access_the_site(): void
    {
        Http::fake(['example.com/*' => Http::response(self::HTML)]);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/portfolios', $this->input())->assertRedirect('/portfolios');
        $portfolio = Portfolio::sole();
        $this->assertSame('https://example.com/img/og.png?a=1&b=2', $portfolio->image_url);
        Http::assertSentCount(1);

        $portfolio->reviews()->create(['user_id' => User::factory()->create()->id, 'rating' => 4]);
        $portfolio->bookmarks()->create(['user_id' => $user->id]);

        foreach (['/portfolios', '/portfolios/search?tag=PHP', "/portfolio/{$portfolio->id}", "/portfolios/{$portfolio->id}/edit",
            '/bookmarks', "/profile/{$user->id}", '/review/rankings/total'] as $page) {
            $this->get($page)->assertOk()->assertSee('og.png');
        }
        Http::assertSentCount(1); // 画面を開いても増えない
    }

    public function test_portfolio_is_posted_even_if_site_is_down(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->actingAs(User::factory()->create())->post('/portfolios', $this->input())->assertRedirect('/portfolios');

        $this->assertNull(Portfolio::sole()->image_url);
    }

    public function test_image_is_updated_when_editing(): void
    {
        $user = User::factory()->create();
        $portfolio = Portfolio::create([...collect($this->input())->except('tags')->all(), 'user_id' => $user->id, 'image_url' => 'https://example.com/old.png']);
        $edit = fn (string $url) => $this->actingAs($user)->put("/portfolios/{$portfolio->id}", $this->input($url))->assertRedirect('/portfolios');

        Http::fake([
            'example.com/*' => Http::sequence()->push('', 500)->push(self::HTML),
            'other.example.com/*' => Http::response('', 500),
        ]);

        $edit('https://example.com/app/'); // 同じURLで取得できない → 今の画像を残す
        $this->assertSame('https://example.com/old.png', $portfolio->fresh()->image_url);

        $edit('https://example.com/app/');
        $this->assertStringContainsString('og.png', $portfolio->fresh()->image_url);

        $edit('https://other.example.com/'); // 別のURLで取得できない → 前の画像は使わない
        $this->assertNull($portfolio->fresh()->image_url);
    }

    #[DataProvider('unsafeUrls')]
    public function test_internal_address_is_never_accessed(string $url): void
    {
        Http::fake(['*' => Http::response(self::HTML)]);

        $this->assertNull($this->fetch($url));
        Http::assertNothingSent();
    }

    public static function unsafeUrls(): array
    {
        return array_map(fn ($url) => [$url], [
            'http://127.0.0.1/', 'http://localhost/', 'http://2130706433/', 'http://10.0.0.1/', 'http://192.168.0.1/',
            'http://172.16.0.1/', 'http://169.254.169.254/latest/meta-data/', 'http://100.64.0.1/', 'http://224.0.0.1/', 'http://0.0.0.0/',
            'http://[::1]/', 'https://internal.example.com/', 'https://mixed.example.com/',
            'https://example.com:8080/', 'https://user:pass@example.com/', 'ftp://example.com/', 'https://example.com./',
        ]);
    }

    public function test_redirect_to_internal_address_is_not_followed(): void
    {
        Http::fake([
            'example.com/in' => Http::response('', 302, ['Location' => 'http://169.254.169.254/']),
            'example.com/ok' => Http::response('', 301, ['Location' => '/app/']),
            'example.com/loop' => Http::response('', 302, ['Location' => '/loop']),
            'example.com/app/' => Http::response(self::HTML),
        ]);

        $this->assertNull($this->fetch('https://example.com/in'));
        Http::assertSentCount(1);
        $this->assertStringContainsString('og.png', $this->fetch('https://example.com/ok'));
        $this->assertNull($this->fetch('https://example.com/loop'));
        Http::assertSentCount(7); // 1 + 2 + 4（転送は3回まで）
    }

    public function test_image_url_must_be_http(): void
    {
        Http::fake(['*' => Http::response('<meta property="og:image" content="javascript:alert(1)">')]);

        $this->assertNull($this->fetch('https://example.com/'));
    }
}
