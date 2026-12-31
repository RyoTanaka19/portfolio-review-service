import { useEffect } from "react";
import { Link, router } from "@inertiajs/react";
import PortfolioCard from "@/Components/PortfolioCard";

// ログインした人のトップ画面（自分の様子と、ほかの人の作品）
export default function Dashboard({ userId, stats, waiting, latest }) {
    const numbers = [
        ["投稿した作品", stats.portfolios, `/profile/${userId}`],
        ["届いたレビュー", stats.reviews, `/profile/${userId}`],
        ["未読のお知らせ", stats.unread, "/notifications"],
    ];

    // ベルの数が変わったら、件数も新しくする
    useEffect(() => {
        const update = (e) => {
            if (e.detail !== stats.unread) router.reload({ only: ["stats"] });
        };
        window.addEventListener("notifications-unread", update);
        return () =>
            window.removeEventListener("notifications-unread", update);
    }, [stats.unread]);

    // 上の欄にすべて並んでいるときは、新しい作品の欄を出さない
    const showLatest = latest.length > 0 || waiting.length === 0;

    return (
        <div className="w-full max-w-6xl space-y-10 px-4">
            <div>
                <div className="mx-auto grid max-w-3xl grid-cols-3 divide-x rounded-lg bg-white shadow">
                    {numbers.map(([label, count, href]) => (
                        <Link
                            key={label}
                            href={href}
                            className="px-2 py-4 text-center hover:bg-gray-50"
                        >
                            <span className="block text-xs text-gray-600 sm:text-sm">
                                {label}
                            </span>
                            <span className="mt-1 block text-gray-800">
                                <span className="text-2xl font-bold">{count}</span>{" "}
                                件
                            </span>
                            <span
                                aria-hidden="true"
                                className="mt-1 block text-xs text-blue-700 sm:text-sm"
                            >
                                見る →
                            </span>
                        </Link>
                    ))}
                </div>

                {/* まだ投稿していない人にだけ、投稿をすすめる */}
                {stats.portfolios === 0 && (
                    <p className="mt-4 text-center">
                        <Link
                            href={route("portfolios.create")}
                            className="text-blue-700 hover:underline"
                        >
                            最初の作品を投稿する →
                        </Link>
                    </p>
                )}
            </div>

            {waiting.length > 0 && (
                <Works
                    id="waiting"
                    title="レビューを待っている作品"
                    note="まだ、誰にもレビューされていない作品です。最初の感想を書いてみましょう。"
                    portfolios={waiting}
                    showAll={!showLatest}
                />
            )}
            {showLatest && (
                <Works
                    id="latest"
                    title={waiting.length > 0 ? "ほかの新しい作品" : "新しい作品"}
                    empty="まだ、作品がありません。"
                    portfolios={latest}
                    showAll={latest.length > 0}
                />
            )}
        </div>
    );
}

function Works({ id, title, note, empty, portfolios, showAll }) {
    return (
        <section aria-labelledby={id}>
            <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <h2 id={id} className="text-xl font-bold text-gray-800">
                    {title}
                </h2>
                {showAll && (
                    <Link
                        href={route("portfolios.index")}
                        className="text-sm text-purple-700 hover:underline"
                    >
                        すべての作品を見る →
                    </Link>
                )}
            </div>
            {portfolios.length === 0 ? (
                <p className="mt-4 rounded-lg bg-white p-6 text-center text-gray-600 shadow">
                    {empty}
                </p>
            ) : (
                <>
                    {note && <p className="mt-1 text-sm text-gray-600">{note}</p>}
                    <div className="mt-4 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {portfolios.map((p) => (
                            <PortfolioCard key={p.id} portfolio={p} />
                        ))}
                    </div>
                </>
            )}
        </section>
    );
}
