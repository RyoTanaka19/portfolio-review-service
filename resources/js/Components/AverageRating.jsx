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

// 作品の評価（★の平均と、レビューの件数）
export default function AverageRating({ reviews = [] }) {
    if (reviews.length === 0) {
        return <p className="text-gray-500">まだ、レビューがありません</p>;
    }

    return (
        <p className="text-gray-600">
            <span className="font-bold text-orange-700">
                <span aria-hidden="true">★ </span>
                <span className="sr-only">総合評価 </span>
                {averageRating(reviews)}
            </span>{" "}
            / 5（{reviews.length}件）
        </p>
    );
}
