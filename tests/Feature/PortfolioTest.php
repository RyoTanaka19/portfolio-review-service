<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\Tag;
use App\Models\User;
use App\Services\OgImageFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * 作品の投稿・編集・削除・検索
 */
class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mock(OgImageFetcher::class)->allows('fetch')->andReturnNull(); // 外のサイトにはつながない
        foreach (['PHP', 'React', 'Laravel', 'Ruby'] as $name) {
            Tag::forceCreate(['name' => $name, 'type' => 'portfolio']);
        }
        Tag::forceCreate(['name' => '学生', 'type' => 'user']); // プロフィール用
        [$this->owner, $this->other] = User::factory()->count(2)->create();
    }

    private function input(array $override = []): array
    {
        return [...['title' => '読書メモ', 'description' => '本の感想を残す', 'service_url' => 'https://example.com/', 'tags' => ['PHP', 'React']], ...$override];
    }

    private function postAs(User $user, array $override = []): Portfolio
    {
        $this->actingAs($user)->post('/portfolios', $this->input($override))->assertRedirect('/portfolios');

        return Portfolio::latest('id')->first();
    }

    public function test_guest_can_view_but_cannot_post(): void
    {
        $this->get('/portfolios')->assertOk();
        $this->get('/portfolios/create')->assertRedirect('/login');
        $this->post('/portfolios', $this->input())->assertRedirect('/login');

        $this->assertDatabaseCount('portfolios', 0);
    }

    public function test_user_can_post_with_tags(): void
    {
        $portfolio = $this->postAs($this->owner);

        $this->assertSame($this->owner->id, $portfolio->user_id);
        $this->assertEqualsCanonicalizing(['PHP', 'React'], $portfolio->tags->pluck('name')->all());
    }

    public function test_required_items_are_checked(): void
    {
        $this->actingAs($this->owner)
            ->post('/portfolios', ['title' => '', 'description' => '', 'service_url' => 'URLではない', 'tags' => []])
            ->assertSessionHasErrors(['title', 'description', 'service_url', 'tags']);

        $this->assertDatabaseCount('portfolios', 0);
    }

    public function test_only_portfolio_tags_are_accepted(): void
    {
        $this->actingAs($this->owner);

        foreach ([['学生'], ['PHP', '一覧にないタグ']] as $tags) {
            $this->post('/portfolios', $this->input(['tags' => $tags]))->assertSessionHasErrors('tags');
        }
        $this->post('/portfolios', $this->input(['tags' => [['PHP']]]))->assertSessionHasErrors('tags.0');

        $this->assertDatabaseCount('portfolios', 0); // タグのない作品が残らない
        $this->assertDatabaseCount('tags', 5); // 新しいタグも増えない

        $portfolio = $this->postAs($this->owner);
        $this->put("/portfolios/{$portfolio->id}", $this->input(['title' => '変更', 'tags' => ['学生']]))->assertSessionHasErrors('tags');
        $this->assertSame('読書メモ', $portfolio->fresh()->title);
    }

    public function test_owner_can_edit_and_delete(): void
    {
        $portfolio = $this->postAs($this->owner);

        $this->get("/portfolios/{$portfolio->id}/edit")->assertOk();
        $this->put("/portfolios/{$portfolio->id}", $this->input(['title' => '新しい名前', 'tags' => ['Laravel']]))
            ->assertRedirect('/portfolios');
        $this->assertSame('新しい名前', $portfolio->fresh()->title);
        $this->assertSame(['Laravel'], $portfolio->fresh()->tags->pluck('name')->all());

        $this->deleteJson("/portfolio/{$portfolio->id}")->assertOk();
        $this->assertDatabaseCount('portfolios', 0);
    }

    public function test_other_user_cannot_edit_or_delete(): void
    {
        $portfolio = $this->postAs($this->owner);
        $this->actingAs($this->other);

        $this->get("/portfolios/{$portfolio->id}/edit")->assertForbidden();
        $this->put("/portfolios/{$portfolio->id}", $this->input(['title' => '書き換え']))->assertForbidden();
        $this->deleteJson("/portfolio/{$portfolio->id}")->assertForbidden();

        $this->assertSame('読書メモ', $portfolio->fresh()->title);
    }

    public function test_list_is_newest_first_and_a_missing_page_shows_the_last_one(): void
    {
        $user = User::factory()->create(['name' => 'Tanaka_1']);
        $ids = collect(range(1, 11))->map(fn ($i) => Portfolio::create(['user_id' => $user->id, 'title' => "作品{$i}", 'description' => '説明', 'service_url' => 'https://example.com/'])->id);
        Portfolio::find($ids[0])->update(['title' => '直した作品']); // 更新しても、順番は変わらない
        $data = fn (string $url) => collect($this->get($url)->assertOk()->viewData('page')['props']['portfolios']['data'])->pluck('id')->all();

        $this->assertSame($ids->reverse()->take(10)->values()->all(), $data('/portfolios'));
        $this->assertSame([$ids[0]], $data('/portfolios?page=2'));
        $this->get('/portfolios?page=9')->assertRedirect('/portfolios?page=2');
        $this->get('/portfolios/search?user_name=tanaka&page=9')->assertRedirect('/portfolios/search?user_name=tanaka&page=2');

        // 大文字と小文字が違っても見つかり、% と _ はただの文字として探す
        $this->assertCount(10, $data('/portfolios/search?user_name=tANAKA_'));
        $this->assertSame([], $data('/portfolios/search?user_name=%25'));
        $this->getJson('/autocomplete/users?query=tanaka')->assertJsonPath('0.name', 'Tanaka_1');

        // 文字として読めない条件は、使わずに一覧を出す
        foreach (['user_name[]=a', 'tag[]=a', 'user_name=%00', 'tag=%FF'] as $query) {
            $this->get("/portfolios/search?{$query}")->assertOk();
        }
        $this->getJson('/autocomplete/users?query[]=a')->assertOk()->assertExactJson([]);
    }

    public function test_pages_cannot_be_embedded_in_other_sites(): void
    {
        $this->get('/portfolios')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_search_by_tag_and_user_name(): void
    {
        $this->owner->update(['name' => '山田花子']);
        $this->other->update(['name' => '佐藤次郎']);
        $this->postAs($this->owner, ['title' => '山田の作品', 'tags' => ['PHP']]);
        $this->postAs($this->other, ['title' => '佐藤の作品', 'tags' => ['Ruby']]);

        $titles = fn (array $query) => collect($this->get('/portfolios/search?'.http_build_query($query))
            ->assertOk()->viewData('page')['props']['portfolios']['data'])->pluck('title')->all();

        $this->assertSame(['山田の作品'], $titles(['tag' => 'PHP']));
        $this->assertSame(['佐藤の作品'], $titles(['user_name' => '佐藤']));
        $this->assertSame([], $titles(['tag' => 'PHP', 'user_name' => '佐藤']));
        $this->assertCount(2, $titles([]));
    }

    public function test_list_shows_ten_per_page(): void
    {
        for ($i = 0; $i < 11; $i++) {
            Portfolio::create([...collect($this->input())->except('tags')->all(), 'user_id' => $this->owner->id]);
        }

        $this->get('/portfolios')->assertInertia(fn (Assert $page) => $page->has('portfolios.data', 10)->where('portfolios.total', 11));
        $this->get('/portfolios?page=2')->assertInertia(fn (Assert $page) => $page->has('portfolios.data', 1));
    }
}
