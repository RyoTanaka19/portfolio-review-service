import { Bar } from "react-chartjs-2";
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    Title,
    Tooltip,
} from "chart.js";

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip);

const KEYS = ["technical", "usability", "design", "user_focus"];

// 項目の名前（スマホの幅では、2行に分けて出す）
const LABELS = [
    ["総合評価"],
    ["技術力"],
    ["使い", "やすさ"],
    ["デザイン", "性"],
    ["ユーザー", "目線"],
];
const COLORS = [
    null, // 総合評価は、下のグラデーション
    "rgba(37,99,235,0.7)",
    "rgba(16,185,129,0.7)",
    "rgba(255,105,180,1)",
    "rgba(128,0,128,1)",
];

const isNarrow = (chart) => chart.width < 480;

// 評価しなかった項目は、0点にせず除く。1件もなければ null
const average = (values) => {
    const scores = values.filter((v) => v !== null && v !== undefined);
    return scores.length
        ? scores.reduce((sum, v) => sum + v, 0) / scores.length
        : null;
};

const rainbow = ({ ctx, width }) => {
    const gradient = ctx.createLinearGradient(0, 0, width, 0);
    ["#f87171", "#facc15", "#22c55e", "#3b82f6", "#a855f7"].forEach(
        (color, i) => gradient.addColorStop(i / 4, color)
    );
    return gradient;
};

// レビューの平均点（まだ1件もないときは、グラフの枠の真ん中に文を重ねる）
export default function ReviewChart({ reviews = [] }) {
    const empty = reviews.length === 0;
    const scores = [
        average(reviews.map((r) => average(KEYS.map((key) => r[key])))),
        ...KEYS.map((key) => average(reviews.map((r) => r[key]))),
    ];
    const scoreText = scores.map((s) => (s === null ? "評価なし" : s.toFixed(1)));

    const data = {
        labels: LABELS.map((words) => words.join("")),
        datasets: [
            {
                label: "平均点",
                data: scores,
                backgroundColor: ({ dataIndex, chart }) =>
                    COLORS[dataIndex] ?? rainbow(chart),
            },
        ],
    };

    const options = {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            title: {
                display: true,
                text: "レビュー平均スコア",
                font: { size: 18 },
            },
            tooltip: {
                callbacks: { label: (item) => `平均点: ${scoreText[item.dataIndex]}` },
            },
        },
        scales: {
            x: {
                ticks: {
                    autoSkip: false,
                    maxRotation: 0,
                    color: "#374151",
                    font: ({ chart }) => ({ size: isNarrow(chart) ? 10 : 13 }),
                    // 項目の名前の下に、点数を数字でも出す
                    callback(value, index) {
                        const words = LABELS[index];
                        const name = isNarrow(this.chart)
                            ? words
                            : [words.join("")];
                        return empty ? name : [...name, scoreText[index]];
                    },
                },
            },
            y: { min: 0, max: 5, ticks: { stepSize: 1 } },
        },
    };

    return (
        <div className="relative h-72">
            <Bar
                data={data}
                options={options}
                role="img"
                aria-label={
                    empty
                        ? "レビューの平均点のグラフ"
                        : `レビューの平均点。${LABELS.map(
                              (words, i) => `${words.join("")}は${scoreText[i]}`
                          ).join("、")}`
                }
            />
            {empty && (
                <div className="pointer-events-none absolute inset-0 flex items-center justify-center">
                    <p className="bg-white px-3 py-1 text-gray-600">
                        まだ、レビューがありません
                    </p>
                </div>
            )}
        </div>
    );
}
