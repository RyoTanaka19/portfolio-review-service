<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * AI相談の1日の回数を数える（日本時間の0時に0回へ戻る）
 *
 * 履歴の件数で数えると、履歴を削除すれば何度でも使えてしまうため、履歴とは別に数える
 */
class AdviceDailyLimit
{
    /**
     * 1回分を先に確保する（同時に送られても上限を超えないように、AI を呼ぶ前に数える）
     *
     * @return array<string>|null 確保した分（取り消すときに release に渡す）。上限なら null
     */
    public function reserve(int $userId): ?array
    {
        $reserved = [];

        foreach ($this->limits($userId) as $key => $limit) {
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
     * 今日あと何回使えるか
     */
    public function remaining(int $userId): int
    {
        $rest = [];
        foreach ($this->limits($userId) as $key => $limit) {
            $rest[] = $limit - (int) Cache::get($key, 0);
        }

        return max(0, min($rest));
    }

    /**
     * @return array<string, int> 数える場所 => 上限
     */
    private function limits(int $userId): array
    {
        $today = now('Asia/Tokyo')->toDateString();

        return [
            "advice-count:{$today}:user:{$userId}" => config('services.anthropic.daily_limit_per_user'),
            "advice-count:{$today}:all" => config('services.anthropic.daily_limit_total'),
        ];
    }
}
