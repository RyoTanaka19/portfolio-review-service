import { Link } from "@inertiajs/react";
import AverageRating from "@/Components/AverageRating";

// 作品のカード（一覧とトップ画面で使う。下に足すボタンは children で渡す）
export default function PortfolioCard({ portfolio: p, children }) {
    return (
        <div className="bg-white flex flex-col rounded shadow hover:shadow-lg transition duration-200 overflow-hidden">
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
                    <span className="text-gray-600">画像はありません</span>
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
                    <AverageRating reviews={p.reviews} />
                </div>

                {children}
            </div>
        </div>
    );
}
