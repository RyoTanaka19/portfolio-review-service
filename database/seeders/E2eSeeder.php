<?php

namespace Database\Seeders;

use App\Models\Portfolio;
use App\Models\Review;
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

        // PHPの作品を11件（2ページになる数）と、Rubyの作品を2件
        foreach (range(1, 13) as $i) {
            $portfolio = Portfolio::create([
                'user_id' => $owner->id,
                'title' => "見本の作品{$i}",
                'description' => '画面のテストで使う作品',
                'service_url' => 'https://example.com/',
            ]);
            $portfolio->tags()->sync(Tag::where('name', $i <= 11 ? 'PHP' : 'Ruby')->pluck('id'));
        }

        Review::create(['user_id' => $reviewer->id, 'portfolio_id' => 2, 'rating' => 4, 'technical' => 4]);
    }
}
