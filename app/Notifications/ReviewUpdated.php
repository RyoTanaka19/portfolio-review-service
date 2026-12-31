<?php

namespace App\Notifications;

use App\Models\Review;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ReviewUpdated extends Notification
{
    use Queueable;

    protected $review;
    protected $oldComment;

    public function __construct(Review $review, ?string $oldComment)
    {
        $this->review = $review;
        $this->oldComment = $oldComment;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        $new = $this->review->comment;
        $name = $this->review->user->name;
        $scoreOnly = $this->oldComment === $new;

        return [
            'review_id' => $this->review->id,
            'portfolio_id' => $this->review->portfolio_id,
            'message' => $scoreOnly
                ? "{$name}さんがレビューの評価を変更しました"
                : "{$name}さんがレビューを更新しました",
            'old_comment' => $scoreOnly ? null : ($this->oldComment ?: '(未入力)'),
            'rating' => $this->review->rating,
            'comment' => $new,
        ];
    }
}
