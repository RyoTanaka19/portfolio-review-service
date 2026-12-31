import React from "react";
import axios from "axios";

export default function ReviewList({
    reviews,
    auth,
    isOwner, // 自分の作品か（確認済みにできるのは投稿者だけ）
    portfolioId,
    onToggleChecked,
    onEdit, // 編集ボタン用
    editingReviewId, // 追加: 現在編集中のレビューID
    onConfirmDelete, // 親から渡された削除確認の関数
}) {
    // レビュー確認チェック
    const toggleReviewChecked = async (review) => {
        try {
            const response = await axios.post(
                `/reviews/${review.id}/check`,
                {},
                { headers: { "X-Requested-With": "XMLHttpRequest" } }
            );
            onToggleChecked(review.id, response.data.checked);
        } catch (error) {
            console.error(error);
            alert("レビュー確認通知に失敗しました");
        }
    };

    return (
        <div className="space-y-4">
            {reviews
                .slice()
                .sort((a, b) => {
                    if (!a.comment && b.comment) return 1;
                    if (a.comment && !b.comment) return -1;
                    if (!a.comment && !b.comment) return 0;
                    return a.checked === b.checked ? 0 : a.checked ? 1 : -1;
                })
                .map((review) => {
                    const containerClass = review.comment
                        ? review.checked
                            ? "p-4 border rounded-lg bg-green-100 flex flex-col gap-2"
                            : "p-4 border rounded-lg bg-yellow-50 flex flex-col gap-2"
                        : "p-4 border rounded-lg bg-gray-50 flex flex-col gap-2";

                    return (
                        <div key={review.id} className={containerClass}>
                            <div className="flex justify-between items-center gap-3 mb-2">
                                <div>
                                    <span className="text-gray-700 font-semibold mr-2">
                                        評価: {Number(review.rating).toFixed(1)} / 5
                                    </span>
                                    <span className="text-gray-600 text-sm">
                                        投稿者: {review.user?.name || "不明"}
                                    </span>
                                </div>

                                {auth &&
                                    review.user &&
                                    auth.id === review.user.id &&
                                    review.id !== editingReviewId && ( // ← 追加: 編集中は非表示
                                        <div className="flex shrink-0 gap-2">
                                            {onEdit && (
                                                <button
                                                    onClick={() =>
                                                        onEdit(review)
                                                    }
                                                    className="px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700"
                                                >
                                                    編集
                                                </button>
                                            )}

                                            <button
                                                onClick={() =>
                                                    onConfirmDelete(review.id)
                                                }
                                                className="px-3 py-1 bg-red-600 text-white rounded hover:bg-red-700"
                                            >
                                                削除
                                            </button>
                                        </div>
                                    )}
                            </div>

                            <p className="whitespace-pre-wrap break-words text-gray-600">
                                {review.comment
                                    ? review.comment
                                    : `${
                                          review.user?.name || "不明"
                                      }さんがレビューしました`}
                            </p>

                            {/* 投稿者には切り替えのチェック、ほかの人には確認済みの印だけを出す */}
                            {review.comment && isOwner && (
                                <label className="flex items-center gap-2 text-sm text-gray-700 cursor-pointer self-start">
                                    <input
                                        type="checkbox"
                                        checked={review.checked}
                                        onChange={() =>
                                            toggleReviewChecked(review)
                                        }
                                    />
                                    確認済みにする
                                </label>
                            )}
                            {review.comment && !isOwner && review.checked && (
                                <p className="text-sm text-green-700">
                                    ✓ 作成者が確認済み
                                </p>
                            )}
                        </div>
                    );
                })}
        </div>
    );
}
