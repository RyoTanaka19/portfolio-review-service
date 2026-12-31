import { Head, Link } from "@inertiajs/react";
import { FaXTwitter } from "react-icons/fa6";
import shareToX from "@/shareToX";
import ReviewIndex from "@/Pages/Portfolios/Partials/PortfolioReviews";
import ServiceLink from "@/Components/ServiceLink";
import AppLayout from "@/Layouts/AppLayout";

export default function Show({
    portfolio,
    reviewSummary,
    auth,
    errors,
    flash,
}) {
    return (
        <AppLayout auth={auth}>
            <Head title={portfolio.title} />
            <div className="flex flex-col flex-1">
                <div className="flex-1 flex justify-center py-10 px-4">
                    <div className="w-full max-w-3xl bg-white rounded-lg shadow-md p-5 sm:p-8">
                        {/* タイトル */}
                        <h1 className="text-3xl font-bold mb-6 break-words text-center text-gray-800">
                            {portfolio.title}
                        </h1>

                        {/* 投稿者だけに出すボタン */}
                        {auth?.user?.id === portfolio.user_id && (
                            <div className="mb-6 flex flex-wrap justify-center gap-3">
                                {[
                                    [
                                        "アクセス分析を見る →",
                                        `/portfolio/${portfolio.id}/accesses`,
                                    ],
                                    [
                                        "作品を編集",
                                        `/portfolios/${portfolio.id}/edit`,
                                    ],
                                ].map(([label, href]) => (
                                    <Link
                                        key={href}
                                        href={href}
                                        className="rounded border border-blue-600 bg-white px-4 py-2 text-blue-700 hover:bg-blue-50"
                                    >
                                        {label}
                                    </Link>
                                ))}
                            </div>
                        )}

                        {/* OGP画像 */}
                        <div className="mb-6 flex justify-center">
                            {portfolio.image_url ? (
                                <img
                                    src={portfolio.image_url}
                                    alt={portfolio.title}
                                    className="w-full max-w-md object-cover rounded"
                                />
                            ) : (
                                <div className="w-full max-w-md h-48 flex items-center justify-center bg-gray-200 rounded">
                                    <span className="text-gray-600 text-base">
                                        画像はありません
                                    </span>
                                </div>
                            )}
                        </div>

                        {/* 作品のサイトへの入口 */}
                        {portfolio.service_url && (
                            <div className="mb-8 text-center">
                                <ServiceLink
                                    portfolio={portfolio}
                                    linkClassName="inline-block rounded bg-blue-600 px-8 py-3 font-semibold text-white hover:bg-blue-700"
                                />
                                {!portfolio.service_closed && (
                                    <p className="mt-2 break-all text-sm text-gray-600">
                                        {portfolio.service_url}
                                    </p>
                                )}
                            </div>
                        )}

                        {/* 作品説明 */}
                        {portfolio.description && (
                            <div className="mb-6">
                                <h2 className="text-xl font-semibold mb-1 text-gray-700">
                                    作品説明
                                </h2>
                                <p className="whitespace-pre-wrap break-words text-gray-600">
                                    {portfolio.description}
                                </p>
                            </div>
                        )}

                        {/* 作成者表示 */}
                        {portfolio.user_name && (
                            <div className="mb-6">
                                <h2 className="text-xl font-semibold mb-1 text-gray-700">
                                    作成者
                                </h2>
                                <p className="text-gray-600">
                                    <Link
                                        href={`/profile/${portfolio.user_id}`}
                                        className="hover:underline text-blue-600"
                                    >
                                        {portfolio.user_name}
                                    </Link>
                                </p>
                            </div>
                        )}

                        {/* GitHub URL */}
                        {portfolio.repository_url && (
                            <div className="mb-6">
                                <h2 className="text-xl font-semibold mb-2 text-gray-700">
                                    リポジトリURL
                                </h2>
                                <a
                                    href={portfolio.repository_url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="text-blue-600 hover:underline break-all"
                                >
                                    {portfolio.repository_url}
                                </a>
                            </div>
                        )}

                        {/* タグ */}
                        {portfolio.tags?.length > 0 && (
                            <div className="mb-6">
                                <h2 className="text-xl font-semibold mb-2 text-gray-700">
                                    タグ
                                </h2>
                                <div className="flex flex-wrap gap-2">
                                    {portfolio.tags.map((tag, idx) => (
                                        <span
                                            key={idx}
                                            className="inline-flex items-center bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-sm cursor-default"
                                        >
                                            {tag}
                                        </span>
                                    ))}
                                </div>
                            </div>
                        )}

                        {/* レビュー（読むのは誰でもでき、書くにはログインが必要） */}
                        <ReviewIndex
                            portfolio={portfolio}
                            reviewSummary={reviewSummary}
                            auth={auth}
                            errors={errors}
                            flash={flash}
                        />
                        {!auth?.user && (
                            <div className="mb-6 text-center">
                                <Link
                                    href={route("login", {
                                        portfolio: portfolio.id,
                                    })}
                                    className="text-blue-600 hover:underline"
                                >
                                    レビューを投稿するにはログインしてください
                                </Link>
                            </div>
                        )}

                        {/* Xでシェアするボタン */}
                        {auth?.user && !portfolio.service_closed && (
                            <div className="mb-6 text-center">
                                <a
                                    href={shareToX(portfolio)}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    className="inline-flex items-center gap-2 rounded-full bg-black px-5 py-2 font-semibold text-white hover:bg-gray-800"
                                >
                                    <FaXTwitter aria-hidden="true" />
                                    Xでシェア
                                </a>
                            </div>
                        )}

                        {/* 一覧に戻る */}
                        <div className="text-center mt-8">
                            <Link
                                href="/portfolios"
                                className="inline-block px-6 py-2 bg-purple-600 text-white rounded hover:bg-purple-700"
                            >
                                一覧に戻る
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
