<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * 投稿を受け付けられないときに、日本語で理由を伝える
 */
class PortfolioValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_reasons_are_shown_in_japanese(): void
    {
        $this->actingAs(User::factory()->create())->post('/portfolios', [
            'title' => str_repeat('あ', 256),
            'service_url' => 'example',
            'repository_url' => 'https://example.com/'.str_repeat('a', 255),
        ])->assertSessionHasErrors([
            'title' => '作品タイトル は 255 文字以下で入力してください。',
            'description' => '作品説明 は必須です。',
            'service_url' => 'サービスURL は、https:// から始まる正しいURLを入力してください。',
            'repository_url' => 'リポジトリURL は 255 文字以下で入力してください。',
            'tags' => 'タグ は必須です。',
        ]);

        $this->assertDatabaseCount('portfolios', 0);
    }
}
