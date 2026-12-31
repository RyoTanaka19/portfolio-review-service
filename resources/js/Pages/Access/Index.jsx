import { Head, Link } from "@inertiajs/react";
import AppLayout from "@/Layouts/AppLayout";
import { Line, Bar } from "react-chartjs-2";
import {
    Chart as ChartJS,
    Tooltip,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    BarElement,
} from "chart.js";

ChartJS.register(
    Tooltip,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    BarElement
);

const COLOR = "#2563eb"; // ほかの画面の青（blue-600）と同じ

// 人数の目盛り（1人未満には区切らない）
const peopleScale = {
    beginAtZero: true,
    suggestedMax: 3,
    ticks: { precision: 0, callback: (value) => `${value}人` },
    grid: { color: "#e5e7eb" },
};

// 「2026-12-28」を「12/28」にする
const shortDate = (date) => date.slice(5).split("-").map(Number).join("/");

function Card({ title, note, children }) {
    return (
        <section className="rounded-lg bg-white p-5 shadow sm:p-8">
            <h2 className="text-xl font-bold text-gray-800">{title}</h2>
            <p className="mb-6 mt-1 text-sm text-gray-600">{note}</p>
            {children}
        </section>
    );
}

const Empty = ({ children }) => (
    <p className="py-10 text-center text-gray-600">{children}</p>
);

// 作品のサイトを開いた人数を、投稿者だけに見せる画面
export default function Index({
    portfolio,
    accessData,
    totalUsers,
    tagAccessData,
}) {
    const lineData = {
        labels: accessData.map((item) => shortDate(item.accessed_at)),
        datasets: [
            {
                data: accessData.map((item) => item.count),
                borderColor: COLOR,
                backgroundColor: COLOR,
                borderWidth: 2,
                // 日数が多いときは、点が重なって見づらいため出さない
                pointRadius: accessData.length > 60 ? 0 : 3,
                pointHoverRadius: 6,
            },
        ],
    };
    const lineOptions = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: "index", intersect: false },
        plugins: {
            tooltip: {
                displayColors: false,
                callbacks: {
                    title: ([item]) => accessData[item.dataIndex].accessed_at,
                    label: (item) => `${item.parsed.y}人`,
                },
            },
        },
        scales: {
            x: {
                ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 8 },
                grid: { display: false },
            },
            y: peopleScale,
        },
    };

    const barData = {
        labels: tagAccessData.map((tag) => tag.tag_name),
        datasets: [
            {
                data: tagAccessData.map((tag) => tag.user_count),
                backgroundColor: COLOR,
                borderRadius: 4,
                maxBarThickness: 24,
            },
        ],
    };
    const barOptions = {
        indexAxis: "y",
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            tooltip: {
                displayColors: false,
                callbacks: { label: (item) => `${item.parsed.x}人` },
            },
        },
        scales: { x: peopleScale, y: { grid: { display: false } } },
    };

    return (
        <AppLayout>
            <Head title={`${portfolio.title} のアクセス分析`} />
            <div className="mx-auto max-w-4xl space-y-6 px-4 py-10">
                <h1 className="break-words text-center text-2xl font-bold text-blue-600 sm:text-3xl">
                    {portfolio.title}
                    <span className="inline-block">のアクセス分析</span>
                </h1>

                <div className="rounded-lg bg-white p-5 text-center shadow sm:p-8">
                    <p className="text-gray-700">
                        これまでにサイトを開いた人
                        <span className="mt-1 block text-4xl font-bold text-gray-900">
                            {totalUsers}
                            <span className="ml-1 text-lg">人</span>
                        </span>
                    </p>
                    <p className="mt-3 text-sm leading-relaxed text-gray-600">
                        ログインしている人だけを数えています（自分は含みません）。
                        <br />
                        同じ人が何回開いても、1人と数えます。
                    </p>
                </div>

                <Card
                    title="日ごとの人数"
                    note="その日に、作品のサイトを開いた人の数です。"
                >
                    {accessData.length > 0 ? (
                        <div className="h-72">
                            <Line
                                data={lineData}
                                options={lineOptions}
                                role="img"
                                aria-label={`日ごとの人数の折れ線グラフ。${accessData
                                    .filter((item) => item.count > 0)
                                    .slice(-10)
                                    .map(
                                        (item) =>
                                            `${item.accessed_at}は${item.count}人`
                                    )
                                    .join("、")}`}
                            />
                        </div>
                    ) : (
                        <Empty>まだ、だれもサイトを開いていません</Empty>
                    )}
                </Card>

                <Card
                    title="使っている技術ごとの人数"
                    note="サイトを開いた人が、プロフィールに登録している技術のタグです。"
                >
                    {tagAccessData.length > 0 ? (
                        <div
                            style={{ height: tagAccessData.length * 40 + 40 }}
                        >
                            <Bar
                                data={barData}
                                options={barOptions}
                                role="img"
                                aria-label={`使っている技術ごとの人数の棒グラフ。${tagAccessData
                                    .map(
                                        (tag) =>
                                            `${tag.tag_name}は${tag.user_count}人`
                                    )
                                    .join("、")}`}
                            />
                        </div>
                    ) : (
                        <Empty>
                            使っている技術のタグを登録した人は、まだ開いていません
                        </Empty>
                    )}
                </Card>

                <div className="text-center">
                    <Link
                        href={`/portfolio/${portfolio.id}`}
                        className="inline-block rounded bg-blue-600 px-6 py-2 text-white hover:bg-blue-700"
                    >
                        作品の詳細に戻る
                    </Link>
                </div>
            </div>
        </AppLayout>
    );
}
