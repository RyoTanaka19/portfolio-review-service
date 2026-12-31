<?php

namespace Database\Seeders;

use App\Models\Access;
use App\Models\Portfolio;
use App\Models\Review;
use App\Models\ReviewSummary;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 画面の操作のテスト（e2e）で使う見本のデータ
 */
class E2eSeeder extends Seeder
{
    public function run(): void
    {
        // 普段使うデータベースに見本が混ざらないようにする
        if (DB::connection()->getDatabaseName() !== 'e2e') {
            throw new RuntimeException('E2eSeederは、e2eという名前のデータベースでだけ使えます');
        }

        $this->call(TagSeeder::class);

        $owner = User::factory()->create(['name' => '見本作者', 'email' => 'owner@example.com']);
        $reviewer = User::factory()->create(['name' => '見本評価者', 'email' => 'reviewer@example.com']);

        User::factory()->create(['name' => 'Googleの人', 'email' => 'google@example.com', 'social_id' => 'google-1']);
        User::factory()->create(['name' => '名前を変える人', 'email' => 'editor@example.com']);
        Tag::create(['name' => '見本の技術', 'type' => 'user']);

        // PHPの作品を11件（2ページになる数）と、Rubyの作品を2件
        foreach (range(1, 13) as $i) {
            $portfolio = Portfolio::create([
                'user_id' => $owner->id,
                'title' => "見本の作品{$i}",
                'description' => '画面のテストで使う作品',
                'service_url' => $i === 12 ? 'https://closed.invalid/' : 'https://example.com/', // 12は、もう開けないサイト
            ]);
            $portfolio->tags()->sync(Tag::where('name', $i <= 11 ? 'PHP' : 'Ruby')->pluck('id'));
        }

        Review::create(['user_id' => $reviewer->id, 'portfolio_id' => 2, 'rating' => 4, 'technical' => 4]);

        Access::create(['user_id' => $reviewer->id, 'portfolio_id' => 2, 'accessed_at' => now('Asia/Tokyo')->subDays(3)->toDateString()]);

        // 前に作ったまとめ（そのあとレビューが変わったことにして、作り直せる状態にする）
        ReviewSummary::create([
            'portfolio_id' => 2,
            'content' => [
                'strengths' => [['item' => '技術力', 'detail' => '見本の強みです。']],
                'weaknesses' => [],
                'improvements' => [],
                'advice' => [['title' => '見本のアドバイス', 'detail' => '見本の理由です。']],
            ],
            'scores' => ['technical' => ['average' => 4, 'count' => 1]],
            'review_count' => 1,
            'reviews_hash' => str_repeat('0', 64),
        ]);
    }
}
