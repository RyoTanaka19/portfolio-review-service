import { router } from "@inertiajs/react";
import axios from "axios";
import timeAgo from "@/timeAgo";

// お知らせが変わったことを、ヘッダーのベルに伝える
export const notifyChanged = () =>
    window.dispatchEvent(new Event("notifications-changed"));

// お知らせ1件（押すと読んだことにして、作品のレビューを開く。削除されたものは、読んだことにするだけ）
export default function NotificationItem({ notification: n, onOpen }) {
    const read = async () => {
        if (n.read) return;
        // 読んだことにできなくても、作品は開く
        await axios.patch(`/notifications/${n.id}/read`).catch(() => {});
        notifyChanged();
    };
    const open = () => {
        if (!n.url) return read();
        onOpen?.();
        // 書きかけの確認で移動をやめたときは、読んだことにしない
        router.visit(n.url, { onStart: read });
    };

    const content = (
        <>
            <span
                className={`block ${
                    n.read ? "text-gray-600" : "font-bold text-gray-900"
                }`}
            >
                {!n.read && <span className="sr-only">未読 </span>}
                {n.message}
            </span>
            {n.portfolio_title && (
                <span className="mt-1 block truncate text-sm text-blue-700">
                    {n.portfolio_title}
                </span>
            )}
            {n.gone && (
                <span className="mt-1 block text-sm text-gray-600">
                    {n.gone}
                </span>
            )}
            {n.rating && (
                <span className="mt-1 block text-sm text-gray-600">
                    評価: {Number(n.rating).toFixed(1)} / 5
                </span>
            )}
            {n.old_comment && (
                <span className="mt-1 line-clamp-2 text-sm text-gray-600">
                    前のコメント: {n.old_comment}
                </span>
            )}
            {n.comment && (
                <span className="mt-1 line-clamp-2 text-sm text-gray-600">
                    コメント: {n.comment}
                </span>
            )}
            <time
                dateTime={n.created_at}
                title={new Date(n.created_at).toLocaleString("ja-JP")}
                className="mt-1 block text-xs text-gray-600"
            >
                {timeAgo(n.created_at)}
            </time>
        </>
    );

    const className = `block w-full break-words border-l-4 px-4 py-3 text-left ${
        n.read ? "border-transparent" : "border-red-500"
    }`;

    return n.url || !n.read ? (
        <button
            type="button"
            onClick={open}
            className={`${className} hover:bg-gray-100`}
        >
            {content}
        </button>
    ) : (
        <div className={className}>{content}</div>
    );
}
