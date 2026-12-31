<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Models\Portfolio;
use Illuminate\Http\Request;
use App\Notifications\ReviewCreated;
use App\Notifications\ReviewUpdated;
use App\Notifications\ReviewChecked;
use Inertia\Inertia;
use App\Helpers\ReviewHelper;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    /**
     * 新しいレビューを投稿する
     */
    public function store(Request $request, Portfolio $portfolio)
    {
        // 自分の作品にはレビューできない（自分で点数を上げられないようにするため）
        if ($portfolio->user_id === $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => '自分の作品にはレビューできません',
            ], 403);
        }

        // レビューは1人1作品につき1回
        if ($portfolio->reviews()->where('user_id', $request->user()->id)->exists()) {
            return $this->alreadyReviewed();
        }

        $values = $this->reviewValues($request);

        try {
            // レビューを保存
            $review = Review::create([
                'user_id' => $request->user()->id,
                'portfolio_id' => $portfolio->id,
                ...$values,
            ]);

            // コメントがある場合、作品の投稿者に通知
            if (!empty($review->comment)) {
                $portfolio->user->notify(new ReviewCreated($review));
            }

            // ランキングキャッシュを削除
            ReviewHelper::clearRankingCache();

            return response()->json([
                'success' => true,
                'message' => 'レビューしました！',
                'review' => $review->load('user')
            ]);
        } catch (UniqueConstraintViolationException $e) {
            // ほぼ同時に2回送られたとき（データベースの決まりで2件目が止まる）
            return $this->alreadyReviewed();
        } catch (\Throwable $e) {
            report($e); // 詳しい内容は記録にだけ残す

            return response()->json([
                'success' => false,
                'message' => 'レビュー作成に失敗しました。',
            ], 500);
        }
    }

    /**
     * 入力を確かめて、保存する値（総合評価は4項目の平均）にする
     * 間違いがあるときは、理由を422で返す
     */
    private function reviewValues(Request $request): array
    {
        $items = ['technical', 'usability', 'design', 'user_focus'];

        $validated = $request->validate([
            'comment' => 'nullable|string|max:1000',
            ...array_fill_keys($items, 'nullable|integer|between:1,5'),
        ]);

        $scores = array_map(fn ($item) => $validated[$item] ?? null, array_combine($items, $items));
        $rated = array_filter($scores, fn ($score) => $score !== null);

        if ($rated === []) {
            throw ValidationException::withMessages(['general' => 'いずれかの評価を入力してください']);
        }

        return [
            'comment' => $validated['comment'] ?? null,
            'rating' => round(array_sum($rated) / count($rated), 1),
            ...$scores,
        ];
    }

    /**
     * すでにレビューしているときの返事
     */
    private function alreadyReviewed()
    {
        return response()->json([
            'success' => false,
            'message' => 'この作品にはレビュー済みです。内容は「編集」から書き直せます',
        ], 409);
    }

    /**
     * レビューを削除する
     */
    public function destroy(Portfolio $portfolio, $reviewId)
    {
        // レビューが存在するか確認
        $review = Review::where('id', $reviewId)
            ->where('portfolio_id', $portfolio->id)
            ->first();

        if (!$review) {
            return response()->json([
                'success' => true,
                'message' => 'レビューはすでに削除されています',
                'review_id' => $reviewId
            ]);
        }

        // 削除権限の確認
        if ($review->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => '権限がありません'
            ], 403);
        }

        try {
            // レビューを削除
            $review->delete();

            // ランキングキャッシュを削除
            ReviewHelper::clearRankingCache();

            return response()->json([
                'success' => true,
                'message' => 'レビューを削除しました！',
                'review_id' => $review->id
            ]);
        } catch (\Throwable $e) {
            report($e); // 詳しい内容は記録にだけ残す

            return response()->json([
                'success' => false,
                'message' => 'レビュー削除に失敗しました',
            ], 500);
        }
    }

    /**
     * レビューを更新する
     */
    public function update(Request $request, Portfolio $portfolio, Review $review)
    {
        // 更新対象のレビューが正しいか確認
        if ($review->portfolio_id !== $portfolio->id) {
            abort(404, 'レビューが見つかりません');
        }

        // 更新権限の確認
        if ($review->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => '権限がありません'
            ], 403);
        }

        $values = $this->reviewValues($request);

        try {
            $oldComment = $review->comment;

            // レビューを更新
            $review->update($values);

            // コメントか点数が変わったとき、作品の投稿者に通知（自分の作品への古いレビューなら送らない）
            $changed = $review->wasChanged(['comment', 'technical', 'usability', 'design', 'user_focus']);
            if ($changed && !empty($review->comment) && $review->user_id !== $portfolio->user_id) {
                $portfolio->user->notify(new ReviewUpdated($review, $oldComment));
            }

            // ランキングキャッシュを削除
            ReviewHelper::clearRankingCache();

            return response()->json([
                'success' => true,
                'message' => 'レビューを更新しました！',
                'review' => $review->load('user')
            ]);
        } catch (\Throwable $e) {
            report($e); // 詳しい内容は記録にだけ残す

            return response()->json([
                'success' => false,
                'message' => 'レビュー更新に失敗しました',
            ], 500);
        }
    }

    /**
     * レビューの確認ステータスを切り替える
     */
    public function checkReview(Review $review)
    {
        $user = auth()->user();

        // 確認済みにできるのは、作品の投稿者だけ
        if ($review->portfolio->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => '権限がありません',
            ], 403);
        }

        $wasChecked = $review->checked;

        // 確認ステータスを切り替え
        $review->checked = !$wasChecked;
        $review->save();

        // 確認ステータス変更通知（自分が書いたレビューなら送らない）
        if (!$wasChecked && $review->checked && $review->user_id !== $user->id) {
            $review->user->notify(new ReviewChecked($user, $review));
        }

        return response()->json([
            'success' => true,
            'checked' => $review->checked,
        ]);
    }

    // -----------------------------
    // ランキング関連メソッド（キャッシュ対応済）
    // -----------------------------
    /**
     * 総合ランキングを取得
     */
    public function ranking()
    {
        return $this->getRanking('rating', 'Reviews/Rankings/Total');
    }

    /**
     * 技術ランキングを取得
     */
    public function rankingTechnical()
    {
        return $this->getRanking('technical', 'Reviews/Rankings/Technical');
    }

    /**
     * 使用感ランキングを取得
     */
    public function rankingUsability()
    {
        return $this->getRanking('usability', 'Reviews/Rankings/Usability');
    }

    /**
     * デザインランキングを取得
     */
    public function rankingDesign()
    {
        return $this->getRanking('design', 'Reviews/Rankings/Design');
    }

    /**
     * ユーザー重視ランキングを取得
     */
    public function rankingUserFocus()
    {
        return $this->getRanking('user_focus', 'Reviews/Rankings/UserFocus');
    }

    /**
     * 指定した評価のランキングを取得
     */
    private function getRanking(string $avgColumn, string $view)
    {
        $portfolios = ReviewHelper::getRanking($avgColumn);

        return Inertia::render($view, [
            'portfolios' => $portfolios,
        ]);
    }
}
