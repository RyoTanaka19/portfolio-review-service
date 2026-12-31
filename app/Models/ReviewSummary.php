<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * AI が作った、レビューの分析結果（1つの作品に1件。作り直すと上書きする）
 */
class ReviewSummary extends Model
{
    protected $fillable = ['portfolio_id', 'content', 'scores', 'review_count', 'reviews_hash'];

    protected $casts = ['content' => 'array', 'scores' => 'array'];

    public function portfolio()
    {
        return $this->belongsTo(Portfolio::class);
    }
}
