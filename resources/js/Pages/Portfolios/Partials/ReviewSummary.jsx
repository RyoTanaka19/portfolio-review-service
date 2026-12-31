import { useState } from "react";
import axios from "axios";

// この件数より少ないと、結果は参考程度と伝える
const ENOUGH_REVIEWS = 3;

// 項目の名前 => 点数の名前と色（ランキングの色とそろえる）
const ITEMS = {
    技術力: { key: "technical", badge: "bg-blue-100 text-blue-800" },
    使いやすさ: { key: "usability", badge: "bg-green-100 text-green-800" },
    デザイン性: { key: "design", badge: "bg-pink-100 text-pink-800" },
    ユーザー目線: { key: "user_focus", badge: "bg-purple-100 text-purple-800" },
};

// 強み・弱み（4項目のどれかと、その点数）
function Points({ title, points, scores, empty }) {
    return (
        <div>
            <h3 className="font-semibold text-gray-800">{title}</h3>
            {points.length === 0 && (
                <p className="mt-2 text-gray-600">{empty}</p>
            )}
            <ul className="mt-2 space-y-3">
                {points.map((point) => {
                    const item = ITEMS[point.item];
                    // 点数は AI の文ではなく、サーバーで計算したものを出す
                    const average = scores[item?.key]?.average;
                    return (
                        <li key={point.item}>
                            <span
                                className={`inline-block rounded px-2 py-0.5 text-sm font-semibold ${item?.badge}`}
                            >
                                {point.item}
                                {average != null &&
                                    ` ${Number(average).toFixed(1)} / 5`}
                            </span>
                            <p className="mt-1 text-gray-700">{point.detail}</p>
                        </li>
                    );
                })}
            </ul>
        </div>
    );
}

// 改善点・アドバイス（題名と、くわしい説明）
function Steps({ steps }) {
    return (
        <ol className="mt-2 list-decimal space-y-3 pl-5 text-gray-700">
            {steps.map((step, index) => (
                <li key={index}>
                    <span className="font-semibold text-gray-800">
                        {step.title}
                    </span>
                    <p className="mt-1">{step.detail}</p>
                </li>
            ))}
        </ol>
    );
}

export default function ReviewSummary({
    portfolioId,
    reviewCount,
    initial,
    onCreated,
}) {
    const [{ summary, outdated, limit_message: limitMessage }, setState] = useState(initial);
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState("");

    const create = async () => {
        setLoading(true);
        setError("");
        try {
            const { data } = await axios.post(
                `/portfolio/${portfolioId}/review-summary`
            );
            setState(data);
            onCreated("AIがレビューを分析しました");
        } catch (err) {
            setError(
                err.response?.data?.error ||
                    "通信に失敗しました。時間をおいて、もう一度お試しください。"
            );
        } finally {
            setLoading(false);
        }
    };

    const canCreate = reviewCount > 0 && (!summary || outdated);

    return (
        <section className="mb-8 rounded-lg border border-green-200 bg-green-50 p-5">
            <h2 className="text-xl font-semibold text-gray-700">
                AIレビュー分析
            </h2>
            <p className="mt-1 text-sm text-gray-600">
                届いた点数とコメントをAIが分析し、作品をもっと良くするためのアドバイスをお伝えします。
                <br />
                結果は、あなただけが見られます。
            </p>

            {summary && (
                <div className="mt-4 space-y-5 rounded bg-white p-4">
                    <div className="grid gap-5 md:grid-cols-2">
                        <Points
                            title="強み"
                            points={summary.strengths}
                            scores={summary.scores}
                            empty="はっきりした強みは、まだ見つかっていません。"
                        />
                        <Points
                            title="弱み"
                            points={summary.weaknesses}
                            scores={summary.scores}
                            empty="はっきりした弱みは、まだ見つかっていません。"
                        />
                    </div>

                    <div className="border-t pt-4">
                        <h3 className="font-semibold text-gray-800">改善点</h3>
                        {summary.improvements.length === 0 ? (
                            <p className="mt-2 text-gray-600">
                                コメントから読み取れる改善点は、まだありません。
                            </p>
                        ) : (
                            <Steps steps={summary.improvements} />
                        )}
                    </div>

                    <div className="rounded border border-green-300 bg-green-50 p-4">
                        <h3 className="font-semibold text-green-800">
                            AIからのアドバイス
                        </h3>
                        <p className="mt-1 text-sm text-gray-600">
                            点数とコメントを合わせて読んだ、AI独自の考えです。
                        </p>
                        <Steps steps={summary.advice} />
                    </div>

                    {summary.review_count < ENOUGH_REVIEWS && (
                        <p className="text-sm text-gray-500">
                            レビューが少ないため、参考程度にご覧ください。
                        </p>
                    )}
                </div>
            )}

            {reviewCount === 0 && (
                <p className="mt-4 text-gray-700">
                    レビューが届くと使えるようになります。
                </p>
            )}

            {summary && outdated && reviewCount > 0 && (
                <p className="mt-4 text-gray-700">
                    前回の分析のあとに、レビューが変わりました。
                </p>
            )}

            {error && (
                <p role="alert" className="mt-4 text-sm text-red-600">
                    {error}
                </p>
            )}

            {canCreate && (
                <div className="mt-4 text-center">
                    <button
                        type="button"
                        onClick={create}
                        disabled={loading || limitMessage !== null}
                        className="rounded bg-green-600 px-6 py-2 font-semibold text-white enabled:hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        {loading
                            ? "分析しています..."
                            : summary
                              ? "もう一度分析する"
                              : "強みと改善点を見る"}
                    </button>
                    <p role="status" className="mt-2 text-sm text-gray-600">
                        {loading
                            ? "30秒ほどかかることがあります。画面を閉じずにお待ちください。"
                            : limitMessage || "分析は、1つの作品につき1日1回です"}
                    </p>
                </div>
            )}
        </section>
    );
}
