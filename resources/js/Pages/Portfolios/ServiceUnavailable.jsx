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
            {/* ヘッダー（約4rem）とフッター（約4.5rem）を除いた高さの中央に置く */}
            <div className="flex min-h-[calc(100vh-8.5rem)] items-center justify-center px-4 py-10">
                <div className="w-full max-w-4xl rounded-2xl bg-white px-6 py-12 text-center shadow-lg md:px-12 md:py-20">
                    <h1 className="text-2xl font-bold text-gray-800 md:text-4xl">
                        {title}
                    </h1>
                    <p className="mt-6 break-words text-lg font-semibold text-gray-700 md:mt-8 md:text-2xl">
                        {portfolio.title}
                    </p>
                    <p className="mt-4 leading-relaxed text-gray-600 md:mt-6 md:text-lg">
                        {closed
                            ? "せっかくお越しいただいたのに、申し訳ありません。"
                            : "申し訳ありません。公開を終了したか、一時的に止まっている可能性があります。"}
                        <br />
                        作品の説明やレビューは、引き続きご覧いただけます。
                    </p>

                    <div className="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row md:mt-12 md:gap-4 md:text-lg">
                        <Link
                            href={`/portfolio/${portfolio.id}`}
                            className="rounded bg-blue-600 px-6 py-2 text-white hover:bg-blue-700 md:px-8 md:py-3"
                        >
                            作品の詳細を見る
                        </Link>
                        <Link
                            href="/portfolios"
                            className="rounded bg-purple-500 px-6 py-2 text-white hover:bg-purple-600 md:px-8 md:py-3"
                        >
                            一覧に戻る
                        </Link>
                    </div>

                    {!closed && isOwner && (
                        <p className="mt-8 border-t pt-6 text-sm text-gray-600 md:text-base">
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
