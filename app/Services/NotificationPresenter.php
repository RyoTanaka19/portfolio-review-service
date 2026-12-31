<?php

namespace App\Services;

use App\Models\Portfolio;
use App\Models\Review;
use Illuminate\Support\Collection;

/**
 * お知らせを、画面に出す形にする
 */
class NotificationPresenter
{
    public function present(Collection $notifications): array
    {
        // 確認済みのお知らせの古い記録には作品の番号がないため、レビューから調べる
        $byReview = Review::whereKey($notifications->pluck('data.review_id')->filter())->pluck('portfolio_id', 'id');
        $portfolioId = fn ($n) => $n->data['portfolio_id'] ?? $byReview[$n->data['review_id'] ?? 0] ?? null;
        $titles = Portfolio::whereKey($notifications->map($portfolioId)->filter())->pluck('title', 'id');

        return $notifications->map(function ($n) use ($portfolioId, $titles, $byReview) {
            $id = $portfolioId($n);
            $title = $titles[$id] ?? null;
            [$message, $oldComment] = $this->split($n->data);
            $gone = match (true) {
                $id !== null && $title === null => 'この作品は削除されました',
                ! isset($byReview[$n->data['review_id'] ?? 0]) => 'このレビューは削除されました',
                default => null,
            };

            return [
                'id' => $n->id,
                'message' => $message,
                // 削除されたレビューの内容は、お知らせにも出さない
                'old_comment' => $gone ? null : $oldComment,
                'comment' => $gone ? null : ($n->data['comment'] ?? null),
                'rating' => $gone ? null : ($n->data['rating'] ?? null),
                'portfolio_title' => $title,
                'url' => $gone ? null : route('portfolio.show', $id, absolute: false).'#reviews',
                'gone' => $gone,
                'read' => $n->read_at !== null,
                'created_at' => $n->created_at,
            ];
        })->values()->all();
    }

    // 前の形の記録は、文の中に前と後のコメントが入っているため、取り出して分ける
    private function split(array $data): array
    {
        $message = $data['message'] ?? '';
        if (preg_match('/^(.*?さんがレビューを更新しました)。以前の内容: (.*?) → 現在の内容: /su', $message, $m)) {
            return [$m[1], $m[2]];
        }

        return [$message, $data['old_comment'] ?? null];
    }
}
