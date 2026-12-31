import React, { useState } from "react";
import { Head, Link, router, usePage } from "@inertiajs/react";
import ServiceLink from "@/Components/ServiceLink";
import DeleteDialog from "@/Components/DeleteDialog";
import AppLayout from "@/Layouts/AppLayout";
import axios from "axios";
import BookmarkButton from "@/Components/Bookmark/BookmarkButton";
import PortfolioSearch from "@/Pages/Portfolios/Partials/PortfolioSearch";
import FlashMessage from "@/Components/FlashMessage/FlashMessage";
import Pagination from "@/Components/Pagination/Pagination";

const average = (values) =>
    values.reduce((sum, value) => sum + value, 0) / values.length;

// 総合評価（1件ごとに、評価された項目の平均を出し、さらに全件で平均する）
const averageRating = (reviews) =>
    average(
        reviews.map((r) =>
            average(
                [r.technical, r.usability, r.design, r.user_focus].filter(
                    (score) => score !== null
                )
            )
        )
    ).toFixed(1);

export default function Index({
    portfolios,
    filters = {},
    auth,
    allTags = [],
    flash = {},
}) {
    // 検索ボタンを押したあとの画面かどうか
    const searched = usePage().url.startsWith("/portfolios/search");
    const [portfolioList, setPortfolioList] = useState(portfolios.data || []);
    const [pagination, setPagination] = useState({
        current_page: portfolios.current_page || 1,
        last_page: portfolios.last_page || 1,
        next_page_url: portfolios.next_page_url || null,
        prev_page_url: portfolios.prev_page_url || null,
        total: portfolios.total || 0,
        filters, // 検索したあとに読み込み直しても、条件を残す
    });

    const [flashMessage, setFlashMessage] = useState({
        message: flash.success || flash.error || null,
        type: flash.success ? "success" : flash.error ? "error" : null,
    });

    const [deleting, setDeleting] = useState(null); // 削除を確かめている作品

    const handleDelete = async () => {
        const { id } = deleting;
        try {
            await axios.delete(`/portfolio/${id}`);
        } catch (err) {
            // すでに削除されていた（別のタブで消したなど）ときは、消せたものとして扱う
            if (err.response?.status !== 404) {
                throw new Error(
                    err.response?.data?.error ||
                        "削除できませんでした。時間をおいて、もう一度お試しください。"
                );
            }
        }
        setPortfolioList((prev) => prev.filter((p) => p.id !== id));
        setPagination((prev) => ({ ...prev, total: prev.total - 1 }));
        setFlashMessage({
            message: "ポートフォリオを削除しました",
            type: "success",
        });
    };

    const fetchPage = (page) => {
        if (!page) return;
        // 検索したあとは、絞り込んだままページを移る
        const path = searched ? "/portfolios/search" : "/portfolios";
        router.get(path, { ...pagination.filters, page }, {
            preserveState: true,
            onSuccess: (pageData) => {
                const props = pageData.props.portfolios;
                setPortfolioList(props.data || []);
                setPagination({
                    current_page: props.current_page,
                    last_page: props.last_page,
                    next_page_url: props.next_page_url,
                    prev_page_url: props.prev_page_url,
                    total: props.total,
                    filters: pagination.filters,
                });
            },
        });
    };

    return (
        <AppLayout>
            <Head title="ポートフォリオ一覧" />
            <div className="min-h-screen">
                <FlashMessage
                    message={flashMessage.message}
                    type={flashMessage.type}
                    onClose={() =>
                        setFlashMessage({ message: null, type: null })
                    }
                />

                <h1 className="px-4 pt-8 pb-6 text-3xl font-bold text-center text-purple-400">
                    ポートフォリオ一覧
                </h1>

                {/* 検索フォーム */}
                <div className="mx-4 max-w-4xl rounded-lg bg-white px-4 py-6 shadow lg:mx-auto">
                    <PortfolioSearch
                        allTags={allTags}
                        filters={pagination.filters}
                        total={pagination.total}
                        searched={searched}
                        setPortfolioList={setPortfolioList}
                        setPagination={setPagination}
                    />
                </div>

                {/* ポートフォリオ一覧 */}
                <main className="px-4 md:px-8 py-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    {portfolioList?.map((p) => (
                        <div
                            key={p.id}
                            className="bg-white flex flex-col rounded shadow hover:shadow-lg transition duration-200 overflow-hidden"
                        >
                            {/* OGP画像 */}
                            <Link
                                href={`/portfolio/${p.id}`}
                                className="w-full h-48 bg-gray-200 flex items-center justify-center overflow-hidden"
                            >
                                {p.image_url ? (
                                    <img
                                        src={p.image_url}
                                        alt={p.title}
                                        className="w-full h-full object-cover"
                                    />
                                ) : (
                                    <span className="text-gray-600">
                                        画像はありません
                                    </span>
                                )}
                            </Link>

                            {/* 内容部分 */}
                            <div className="p-4 flex flex-col flex-1 gap-2">
                                <Link
                                    href={`/portfolio/${p.id}`}
                                    className="font-bold text-lg text-blue-500 hover:underline line-clamp-2"
                                >
                                    {p.title}
                                </Link>

                                <Link
                                    href={`/profile/${p.user_id}`}
                                    className="text-sm text-gray-500 hover:underline"
                                >
                                    {p.user_name}
                                </Link>

                                {/* タグ */}
                                {p.tags?.length > 0 && (
                                    <div className="flex flex-wrap gap-2 mt-auto">
                                        {p.tags.map((tag, idx) => (
                                            <span
                                                key={idx}
                                                className="bg-blue-200 text-blue-800 px-2 py-1 rounded text-xs cursor-default"
                                            >
                                                {tag}
                                            </span>
                                        ))}
                                    </div>
                                )}

                                {/* 総合評価 */}
                                <div className="mt-2">
                                    {p.reviews?.length > 0 ? (
                                        <p className="text-gray-600">
                                            <span className="font-bold text-orange-700">
                                                <span aria-hidden="true">
                                                    ★{" "}
                                                </span>
                                                <span className="sr-only">
                                                    総合評価{" "}
                                                </span>
                                                {averageRating(p.reviews)}
                                            </span>{" "}
                                            / 5（{p.reviews.length}件）
                                        </p>
                                    ) : (
                                        <p className="text-gray-500">
                                            まだ、レビューがありません
                                        </p>
                                    )}
                                </div>

                                <div className="mt-2 flex justify-between items-center">
                                    <ServiceLink portfolio={p} />
                                    {auth?.user && (
                                        <BookmarkButton
                                            portfolioId={p.id}
                                            initialBookmarked={
                                                p.is_bookmarked || false
                                            }
                                            onToggle={(_, msg) =>
                                                setFlashMessage({
                                                    message: msg,
                                                    type: "success",
                                                })
                                            }
                                        />
                                    )}
                                </div>
                            </div>
                            {auth?.user && auth.user.id === p.user_id && (
                                <div className="px-4 pb-4 flex justify-end gap-2">
                                    <Link
                                        href={`/portfolios/${p.id}/edit`}
                                        className="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700 text-sm"
                                    >
                                        編集
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={() => setDeleting(p)}
                                        className="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700 text-sm"
                                    >
                                        削除
                                    </button>
                                </div>
                            )}
                        </div>
                    ))}
                </main>

                {portfolioList.length > 0 && (
                    <Pagination
                        pagination={pagination}
                        onPageChange={fetchPage}
                    />
                )}

                {deleting && (
                    <DeleteDialog
                        title="このポートフォリオを削除しますか？"
                        onDelete={handleDelete}
                        onClose={() => setDeleting(null)}
                    >
                        「{deleting.title}
                        」と、届いたレビュー・お気に入り・アクセス数が、まとめて削除されます。この操作は取り消せません。
                    </DeleteDialog>
                )}
            </div>
        </AppLayout>
    );
}
