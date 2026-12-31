<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Services\ReviewSummaryDailyLimit;
use App\Services\ReviewSummaryException;
use App\Services\ReviewSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReviewSummaryController extends Controller
{
    /**
     * 作品に届いたレビューを AI でまとめて、保存する（投稿者だけ）
     */
    public function store(Portfolio $portfolio, ReviewSummaryService $service, ReviewSummaryDailyLimit $dailyLimit): JsonResponse
    {
        abort_if($portfolio->user_id !== Auth::id(), 403);

        $portfolio->load('reviews', 'tags', 'reviewSummary');

        if ($portfolio->reviews->isEmpty()) {
            return $this->error('レビューがまだありません。', 422);
        }

        // 同じレビューから作り直しても料金がかかるだけなので、変わったときだけ受け付ける
        $hash = $portfolio->reviewsHash();
        if ($portfolio->reviewSummary?->reviews_hash === $hash) {
            return $this->error('レビューが変わっていないため、もう一度分析する必要はありません。', 409);
        }

        // 今日の1回分を確保する（上限なら AI を呼ばない）
        $reserved = $dailyLimit->reserve(Auth::id(), $portfolio->id);
        if ($reserved === null) {
            return $this->error($dailyLimit->message(Auth::id(), $portfolio->id) ?? '本日使える回数の上限になりました。明日またお試しください。', 429);
        }

        try {
            $summary = $portfolio->reviewSummary()->updateOrCreate([], [
                'content' => $service->summarize($portfolio),
                'scores' => $portfolio->reviewScores(),
                'review_count' => $portfolio->reviews->count(),
                'reviews_hash' => $hash,
            ]);
        } catch (Throwable $e) {
            // 失敗したときは、回数に数えない
            $dailyLimit->release($reserved);

            // AI の失敗は ReviewSummaryService が記録済み
            if (! $e instanceof ReviewSummaryException) {
                Log::error('AIレビュー分析の保存に失敗しました', ['exception' => $e::class]);
            }

            return $this->error('うまく分析できませんでした。時間をおいて、もう一度お試しください。', 503);
        }

        $portfolio->setRelation('reviewSummary', $summary);

        return response()->json($portfolio->reviewSummaryForOwner($dailyLimit->message(Auth::id(), $portfolio->id)));
    }

    private function error(string $message, int $status): JsonResponse
    {
        return response()->json(['error' => $message], $status);
    }
}
