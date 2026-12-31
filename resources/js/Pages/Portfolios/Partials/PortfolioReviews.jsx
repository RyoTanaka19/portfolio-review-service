import React, { useEffect, useRef, useState } from "react";
import axios from "axios";
import DeleteDialog from "@/Components/DeleteDialog";
import ReviewForm from "@/Pages/Reviews/Partials/ReviewForm";
import ReviewList from "@/Pages/Reviews/Partials/ReviewList";
import ReviewChart from "@/Pages/Reviews/Partials/ReviewChart";
import ReviewSummary from "@/Pages/Portfolios/Partials/ReviewSummary";
import FlashMessage from "@/Components/FlashMessage/FlashMessage";

export default function ReviewIndex({
    portfolio,
    reviewSummary,
    auth,
    errors,
    flash,
}) {
    const [reviews, setReviews] = useState(
        (portfolio.reviews || []).map((r) => ({
            ...r,
            checked: r.checked ?? false,
        }))
    );
    const [flashMessage, setFlashMessage] = useState(flash?.success || "");
    const [editingReview, setEditingReview] = useState(null);
    const [deletingReviewId, setDeletingReviewId] = useState(null); // 削除を確かめているレビュー

    const formRef = useRef(null);

    // 入力欄は一番下に出るため、「編集」を押したらそこまで動かす
    useEffect(() => {
        if (!editingReview) return;
        formRef.current.querySelector("select").focus({ preventScroll: true });
        formRef.current.scrollIntoView({ behavior: "smooth", block: "start" });
    }, [editingReview]);

    const userId = auth?.user?.id;
    const isOwner = userId === portfolio.user_id; // 自分の作品か
    const hasReviewed = reviews.some((r) => r.user_id === userId); // レビュー済みか

    // 投稿 or 更新後の処理
    const handleSuccess = (review, isEdit) => {
        if (isEdit) {
            setReviews((prev) =>
                prev.map((r) =>
                    r.id === review.id ? { ...review, checked: r.checked } : r
                )
            );
            setFlashMessage("レビューを更新しました");
            setEditingReview(null); // 編集終了
        } else {
            setReviews((prev) => [{ ...review, checked: false }, ...prev]);
            setFlashMessage("レビューを投稿しました");
        }
    };

    // 編集ボタン押下
    const handleEdit = (review) => {
        setEditingReview(review);
    };

    // キャンセルボタン押下
    const handleCancelEdit = () => {
        setEditingReview(null);
    };

    // チェック状態切替
    const handleToggleChecked = (reviewId, isChecked) => {
        setReviews((prev) =>
            prev.map((r) =>
                r.id === reviewId ? { ...r, checked: isChecked } : r
            )
        );
    };

    // レビュー削除（モーダルで確かめたあと）
    const handleDelete = async () => {
        const reviewId = deletingReviewId;
        try {
            await axios.delete(
                `/portfolio/${portfolio.id}/reviews/${reviewId}`,
                { headers: { "X-Requested-With": "XMLHttpRequest" } }
            );
        } catch (err) {
            // 作品ごと削除されていたときも、消せたものとして扱う
            if (err.response?.status !== 404) {
                throw new Error(
                    err.response?.data?.message ||
                        "削除できませんでした。時間をおいて、もう一度お試しください。"
                );
            }
        }
        setReviews((prev) => prev.filter((r) => r.id !== reviewId));
        setFlashMessage("レビューを削除しました");
    };

    return (
        <div id="reviews" className="mt-6 mb-6 scroll-mt-20">
            {flashMessage && (
                <FlashMessage
                    message={flashMessage}
                    type="success"
                    onClose={() => setFlashMessage("")}
                />
            )}

            <h2 className="text-xl font-semibold mb-4 text-gray-700">
                レビュー
            </h2>

            <div className="mb-6">
                <ReviewChart reviews={reviews} />
            </div>

            {/* AI のまとめは、投稿者にだけ出す */}
            {reviewSummary && (
                <ReviewSummary
                    portfolioId={portfolio.id}
                    reviewCount={reviews.length}
                    initial={reviewSummary}
                    onCreated={setFlashMessage}
                />
            )}

            <ReviewList
                reviews={reviews}
                auth={auth?.user}
                isOwner={isOwner}
                portfolioId={portfolio.id}
                onToggleChecked={handleToggleChecked}
                onEdit={handleEdit} // 編集ボタン連携
                editingReviewId={editingReview?.id}
                onConfirmDelete={setDeletingReviewId} // 削除を確かめるモーダルを開く
            />

            {deletingReviewId !== null && (
                <DeleteDialog
                    title="このレビューを削除しますか？"
                    onDelete={handleDelete}
                    onClose={() => setDeletingReviewId(null)}
                >
                    点数とコメントが削除されます。この操作は取り消せません。
                </DeleteDialog>
            )}

            {/* 自分の作品・レビュー済みの作品には、投稿欄の代わりに理由を出す */}
            {!editingReview && (isOwner || hasReviewed) && (
                <p className="mt-8 p-4 bg-gray-50 border rounded text-gray-700 text-center">
                    {isOwner
                        ? "自分の作品にはレビューできません"
                        : "レビュー済みです。内容は「編集」から書き直せます"}
                </p>
            )}

            {auth?.user && (editingReview || (!isOwner && !hasReviewed)) && (
                <div ref={formRef} className="mt-8 scroll-mt-20">
                    <h2 className="text-xl font-semibold mb-4 text-gray-700">
                        {editingReview
                            ? "レビューを編集する"
                            : "レビューを投稿する"}
                    </h2>

                    <ReviewForm
                        key={editingReview?.id ?? "new"} // 編集対象切り替えでリセット
                        portfolio={portfolio}
                        errors={errors}
                        onSuccess={(review) =>
                            handleSuccess(review, !!editingReview)
                        }
                        initialData={editingReview} // null の場合は新規投稿
                        onCancel={handleCancelEdit} // キャンセルボタン連携
                    />
                </div>
            )}
        </div>
    );
}
