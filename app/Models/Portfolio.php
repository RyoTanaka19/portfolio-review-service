<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Access;
use Illuminate\Support\Facades\Storage;

class Portfolio extends Model
{
    use HasFactory;

    /** レビューで評価する4項目（reviews の列 => 画面での名前） */
    public const REVIEW_ITEMS = [
        'technical' => '技術力',
        'usability' => '使いやすさ',
        'design' => 'デザイン性',
        'user_focus' => 'ユーザー目線',
    ];

    // 画像パスやGitHub URLも保存できるようにfillableを修正
    protected $fillable = [
        'user_id', 
        'title', 
        'description', 
        'service_url', 
        'repository_url',
        'image_url', // サイトから取得した OGP 画像
        'image_path', // 投稿者が選んだ画像の保存場所
        'service_closed',
    ];

    protected $hidden = ['image_path'];

    protected $casts = [
        'service_closed' => 'boolean', // サービスの公開を終了したか
    ];

    /**
     * 画面に出す画像（投稿者が選んだ画像を優先し、なければ OGP 画像）
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (?string $ogImage) => $this->uploadedImageUrl() ?? $ogImage);
    }

    /**
     * 投稿者が選んだ画像の URL（選んでいなければ null）
     */
    public function uploadedImageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('s3')->url($this->image_path) : null;
    }

    /**
     * 投稿者 (1 Portfolio belongs to 1 User)
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * レビュー (1 Portfolio has many Reviews)
     */
    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    /**
     * タグ (Portfolio belongs to many Tags)
     */
    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * このポートフォリオをブックマークしたユーザー
     * (Bookmarkレコードを取得)
     */
    public function bookmarks()
    {
        return $this->hasMany(Bookmark::class);
    }

    /**
     * このポートフォリオをブックマークしたユーザー一覧
     */
    public function bookmarkedUsers()
    {
        return $this->belongsToMany(User::class, 'bookmarks');
    }
    public function accesses()
    {
        return $this->hasMany(Access::class); // ← PortfolioAccess から Access に変更
    }

    /**
     * AI が作った、レビューの分析結果
     */
    public function reviewSummary()
    {
        return $this->hasOne(ReviewSummary::class);
    }

    /**
     * 項目ごとの平均点と、評価した人数（評価しなかった人は、0点にせず除く）
     *
     * @return array<string, array{average: float|null, count: int}>
     */
    public function reviewScores(): array
    {
        return array_map(function ($key) {
            $scores = $this->reviews->pluck($key)->filter(fn ($score) => $score !== null);

            return [
                'average' => $scores->isEmpty() ? null : round($scores->avg(), 1),
                'count' => $scores->count(),
            ];
        }, array_combine(array_keys(self::REVIEW_ITEMS), array_keys(self::REVIEW_ITEMS)));
    }

    /**
     * レビューの点数とコメントから作る値。前と同じなら、レビューは変わっていない
     */
    public function reviewsHash(): string
    {
        return hash('sha256', $this->reviews->sortBy('id')->values()
            ->map(fn ($review) => $review->only(['id', ...array_keys(self::REVIEW_ITEMS), 'comment']))->toJson());
    }

    /**
     * 投稿者の画面に出す、レビューの分析結果
     */
    public function reviewSummaryForOwner(?string $limitMessage): array
    {
        $summary = $this->reviewSummary;

        return [
            'summary' => $summary ? [
                ...$summary->content,
                'scores' => $summary->scores,
                'review_count' => $summary->review_count,
            ] : null,
            // まとめたあとに、レビューが増えたり変わったりしたか
            'outdated' => $summary !== null && $summary->reviews_hash !== $this->reviewsHash(),
            'limit_message' => $limitMessage, // 今日はもう分析できないときの理由
        ];
    }
}
