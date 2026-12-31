<?php

namespace Tests\Feature;

use App\Models\Portfolio;
use App\Models\Tag;
use App\Models\User;
use App\Services\OgImageFetcher;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

/**
 * 投稿者が選んだ作品の画像（本物の保存先やサイトにはつながない）
 */
class PortfolioImageTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private const OG_IMAGE = 'https://example.com/og.png';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
        $this->mock(OgImageFetcher::class)->allows('fetch')->andReturn(self::OG_IMAGE);
        Tag::create(['name' => 'PHP']);
        $this->user = User::factory()->create();
    }

    private function input(array $input = []): array
    {
        return ['title' => '読書メモ', 'description' => '説明', 'service_url' => 'https://example.com/', 'tags' => ['PHP'], ...$input];
    }

    private function png(int $kilobytes = 0): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('image.png', base64_decode(self::PNG).str_repeat("\0", $kilobytes * 1024));
    }

    private function create(array $input = [])
    {
        return $this->actingAs($this->user)->post('/portfolios', $this->input($input));
    }

    private function edit(array $input = [])
    {
        return $this->actingAs($this->user)->put('/portfolios/'.Portfolio::sole()->id, $this->input($input));
    }

    private function files(): array
    {
        return Storage::disk('s3')->allFiles();
    }

    public function test_selected_image_is_shown_instead_of_og_image_on_every_page(): void
    {
        $this->create(['image' => $this->png()])->assertRedirect('/portfolios');
        $portfolio = Portfolio::sole();
        $this->assertSame([$portfolio->image_path], $this->files());
        $url = Storage::disk('s3')->url($portfolio->image_path);

        $portfolio->reviews()->create(['user_id' => User::factory()->create()->id, 'rating' => 4]);
        $portfolio->bookmarks()->create(['user_id' => $this->user->id]);
        foreach (['/portfolios' => 'portfolios.data.0', "/portfolio/{$portfolio->id}" => 'portfolio', '/bookmarks' => 'portfolios.0',
            "/profile/{$this->user->id}" => 'portfolios.0', '/review/rankings/total' => 'portfolios.0'] as $page => $key) {
            $this->get($page)->assertOk()->assertInertia(fn ($inertia) => $inertia->where("{$key}.image_url", $url)->missing("{$key}.image_path"));
        }
        $this->get("/portfolios/{$portfolio->id}/edit")->assertInertia(fn ($inertia) => $inertia->where('portfolio.uploaded_image_url', $url));
    }

    public function test_og_image_is_shown_when_no_image_is_selected(): void
    {
        $this->create()->assertRedirect('/portfolios');

        $this->assertSame(self::OG_IMAGE, Portfolio::sole()->image_url);
        $this->get('/portfolios/'.Portfolio::sole()->id.'/edit')->assertInertia(fn ($inertia) => $inertia->where('portfolio.uploaded_image_url', null));
    }

    public function test_image_can_be_kept_replaced_and_removed(): void
    {
        $this->create(['image' => $this->png()]);
        $first = Portfolio::sole()->image_path;

        $this->edit(['title' => '新しい題名'])->assertRedirect('/portfolios');
        $this->assertSame($first, Portfolio::sole()->image_path);
        $this->assertSame(self::OG_IMAGE, Portfolio::sole()->getRawOriginal('image_url')); // 選んだ画像のURLと混ざらない

        $this->edit(['image' => $this->png()]);
        $second = Portfolio::sole()->image_path;
        $this->assertNotSame($first, $second);
        $this->assertSame([$second], $this->files()); // 古い画像は残らない

        $this->edit(['remove_image' => '1']);
        $this->assertSame([], $this->files());
        $this->assertSame(self::OG_IMAGE, Portfolio::sole()->image_url); // OGP画像に戻る
    }

    public function test_webp_is_accepted(): void
    {
        $webp = base64_decode('UklGRiIAAABXRUJQVlA4IBYAAAAwAQCdASoBAAEADsD+JaQAA3AAAAAA');
        $this->create(['image' => UploadedFile::fake()->createWithContent('image.webp', $webp)])->assertSessionHasNoErrors();

        $this->assertStringEndsWith('.webp', Portfolio::sole()->image_path);
    }

    public function test_invalid_files_are_rejected(): void
    {
        // 名前は画像でも、中身が画像ではないファイル
        $path = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($path, '<?php echo 1;');

        $files = [
            new UploadedFile($path, 'image.png', 'image/png', null, true),
            UploadedFile::fake()->createWithContent('image.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->createWithContent('image.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7')),
            $this->png(2049),
        ];
        foreach ($files as $file) {
            $this->create(['image' => $file])->assertSessionHasErrors('image');
        }

        $this->assertDatabaseCount('portfolios', 0);
        $this->assertSame([], $this->files());
    }

    public function test_nothing_changes_when_image_cannot_be_saved(): void
    {
        $this->create(['image' => $this->png()]);
        $image = Portfolio::sole()->image_path;
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->allows('putFileAs')->andReturn(false); // 保存先につながらない
        $disk->allows('url')->andReturn('');
        $disk->expects('delete')->never();
        Storage::set('s3', $disk);

        $this->edit(['title' => '新しい題名', 'image' => $this->png()])->assertSessionHasErrors('image');
        $this->create(['image' => $this->png()])->assertSessionHasErrors('image');

        $this->assertSame(['読書メモ', $image], [Portfolio::sole()->title, Portfolio::sole()->image_path]);
    }

    public function test_new_image_is_removed_when_portfolio_cannot_be_saved(): void
    {
        $this->create(['image' => $this->png()]);
        $image = Portfolio::sole()->image_path;
        Portfolio::saving(fn () => throw new \RuntimeException('保存できない'));

        $this->edit(['image' => $this->png()])->assertServerError();
        $this->create(['image' => $this->png()])->assertServerError();

        $this->assertSame([$image], $this->files());
    }

    public function test_only_owner_can_change_image_and_it_is_deleted_with_portfolio_or_account(): void
    {
        $this->create(['image' => $this->png()]);
        $id = Portfolio::sole()->id;
        $this->actingAs(User::factory()->create())->put("/portfolios/{$id}", $this->input(['remove_image' => '1']))->assertForbidden();
        $this->deleteJson("/portfolio/{$id}")->assertForbidden();
        $this->assertCount(1, $this->files());

        $this->actingAs($this->user)->deleteJson("/portfolio/{$id}")->assertOk();
        $this->assertSame([], $this->files());

        $this->create(['image' => $this->png()]);
        $this->delete('/profile', ['password' => 'password'])->assertRedirect('/');
        $this->assertDatabaseCount('portfolios', 0);
        $this->assertSame([], $this->files());
    }
}
