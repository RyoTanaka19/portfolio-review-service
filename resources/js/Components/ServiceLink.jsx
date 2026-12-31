// 作品のサイトへのリンク（公開を終了した作品は、押せない文字にする）
export default function ServiceLink({
    portfolio,
    className = "", // 配置（余白など）
    linkClassName = "text-sm text-blue-500 hover:underline",
    children = "サイトを見る →",
}) {
    if (!portfolio.service_url) return null;

    if (portfolio.service_closed) {
        return (
            <span className={`text-sm text-gray-500 ${className}`}>
                公開は終了しました
            </span>
        );
    }

    return (
        <a
            href={`/portfolio/${portfolio.id}/visit`}
            target="_blank"
            rel="noopener noreferrer"
            className={`${linkClassName} ${className}`}
        >
            {children}
        </a>
    );
}
