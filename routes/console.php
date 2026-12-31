<?php

use App\Helpers\ReviewHelper;
use App\Models\Portfolio;
use App\Services\OgImageFetcher;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('portfolios:refresh-images', function (OgImageFetcher $ogImage) {
    foreach (Portfolio::orderBy('id')->lazy() as $portfolio) {
        $image = $ogImage->fetch($portfolio->service_url);

        if ($image !== null) {
            $portfolio->update(['image_url' => $image]);
        }

        $this->line("{$portfolio->id}: ".($image === null ? '取得できませんでした（今の画像のまま）' : '保存しました'));
    }

    ReviewHelper::clearRankingCache();
})->purpose('すべての作品のOGP画像を取り直す');
