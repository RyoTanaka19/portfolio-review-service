import { useState } from "react";
import { usePage } from "@inertiajs/react";
import LoginDialog from "@/Components/LoginDialog";

// 作品のサイトへのリンク（公開を終了した作品は、押せない文字にする）
// ログインしていない人には、ログインが必要だとモーダルで知らせる
export default function ServiceLink({
    portfolio,
    className = "", // 配置（余白など）
    linkClassName = "text-sm text-blue-600 hover:underline",
    children = "サイトを見る →",
}) {
    const { auth } = usePage().props;
    const [asking, setAsking] = useState(false);

    if (!portfolio.service_url) return null;

    if (portfolio.service_closed) {
        return (
            <span className={`text-sm text-gray-500 ${className}`}>
                公開は終了しました
            </span>
        );
    }

    if (!auth?.user) {
        return (
            <>
                <button
                    type="button"
                    onClick={() => setAsking(true)}
                    className={`${linkClassName} ${className}`}
                >
                    {children}
                </button>
                {asking && (
                    <LoginDialog
                        title="サイトを見るにはログインが必要です"
                        portfolioId={portfolio.id}
                        onClose={() => setAsking(false)}
                    >
                        ログインすると、この作品の画面が開きます。
                    </LoginDialog>
                )}
            </>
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
