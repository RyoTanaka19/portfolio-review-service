<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * AIレビュー分析の1日の回数を数える（日本時間の0時に0回へ戻る）
 *
 * 分析の結果は上書きするので、保存した件数では数えられない。そのため、別に数える
 */
class ReviewSummaryDailyLimit
{
    /**
     * 1回分を先に確保する（同時に送られても上限を超えないように、AI を呼ぶ前に数える）
     *
     * @return array<string>|null 確保した分（取り消すときに release に渡す）。上限なら null
     */
    public function reserve(int $userId, int $portfolioId): ?array
    {
        $reserved = [];

        foreach ($this->limits($userId, $portfolioId) as $key => $limit) {
            Cache::add($key, 0, now()->addDays(2));
            $reserved[] = $key;

            if (Cache::increment($key) > $limit) {
                $this->release($reserved);

                return null;
            }
        }

        return $reserved;
    }

    /**
     * 確保した分を取り消す（AI が答えられなかったときは、回数に数えない）
     *
     * @param  array<string>  $reserved
     */
    public function release(array $reserved): void
    {
        foreach ($reserved as $key) {
            Cache::decrement($key);
        }
    }

    /**
     * 今日はもう分析できないときの理由（まだできるなら null）
     */
    public function message(int $userId, int $portfolioId): ?string
    {
        foreach ($this->limits($userId, $portfolioId) as $key => $limit) {
            if ((int) Cache::get($key, 0) >= $limit) {
                return str_contains($key, ':portfolio:')
                    ? '本日の分析は終わりました。明日もう一度分析できます。'
                    : '本日使える回数の上限になりました。明日またお試しください。';
            }
        }

        return null;
    }

    /**
     * @return array<string, int> 数える場所 => 上限
     */
    private function limits(int $userId, int $portfolioId): array
    {
        $today = now('Asia/Tokyo')->toDateString();

        return [
            "review-summary-count:{$today}:portfolio:{$portfolioId}" => config('services.anthropic.daily_limit_per_portfolio'),
            "review-summary-count:{$today}:user:{$userId}" => config('services.anthropic.daily_limit_per_user'),
            "review-summary-count:{$today}:all" => config('services.anthropic.daily_limit_total'),
        ];
    }
}
