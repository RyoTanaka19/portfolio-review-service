import { Head, Link } from "@inertiajs/react";
import AppLayout from "@/Layouts/AppLayout";

// 作品のサイトを開けないときの、お詫びの画面
export default function ServiceUnavailable({ portfolio, isOwner }) {
    const closed = portfolio.service_closed;
    const title = closed
        ? "このサービスは公開を終了しました"
        : "このサービスを開けませんでした";

    return (
        <AppLayout>
            <Head title={title} />
            <div className="mx-auto max-w-2xl px-4 py-16">
                <div className="rounded-lg bg-white px-6 py-10 text-center shadow">
                    <h1 className="text-2xl font-bold text-gray-800">
                        {title}
                    </h1>
                    <p className="mt-6 break-words font-semibold text-gray-700">
                        {portfolio.title}
                    </p>
                    <p className="mt-4 leading-relaxed text-gray-600">
                        {closed
                            ? "せっかくお越しいただいたのに、申し訳ありません。"
                            : "申し訳ありません。公開を終了したか、一時的に止まっている可能性があります。"}
                        <br />
                        作品の説明やレビューは、引き続きご覧いただけます。
                    </p>

                    <div className="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                        <Link
                            href={`/portfolio/${portfolio.id}`}
                            className="rounded bg-blue-600 px-6 py-2 text-white hover:bg-blue-700"
                        >
                            作品の詳細を見る
                        </Link>
                        <Link
                            href="/portfolios"
                            className="rounded border border-gray-400 bg-white px-6 py-2 text-gray-700 hover:bg-gray-100"
                        >
                            一覧に戻る
                        </Link>
                    </div>

                    {!closed && (
                        <a
                            href={`/portfolio/${portfolio.id}/visit?open=1`}
                            className="mt-6 inline-block text-sm text-blue-600 underline hover:text-blue-800"
                        >
                            それでもサイトを開く
                        </a>
                    )}

                    {!closed && isOwner && (
                        <p className="mt-8 border-t pt-6 text-sm text-gray-600">
                            公開を終了した場合は、
                            <Link
                                href={`/portfolios/${portfolio.id}/edit`}
                                className="text-blue-600 underline hover:text-blue-800"
                            >
                                編集画面
                            </Link>
                            で「公開は終了しました」に印を付けてください。
                        </p>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
