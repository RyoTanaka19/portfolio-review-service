import { useState, useEffect, useRef } from "react";
import { Link } from "@inertiajs/react";
import axios from "axios";
import NotificationItem from "./NotificationItem";

// ヘッダーのベル（新しいお知らせを数件だけ出し、残りは一覧の画面で見せる）
export default function NotificationDropdown({ user }) {
    const [open, setOpen] = useState(false);
    const [notifications, setNotifications] = useState([]);
    const [unread, setUnread] = useState(0);
    const rootRef = useRef(null);
    const buttonRef = useRef(null);

    // 5秒ごとと、読んだときに取り直す
    useEffect(() => {
        if (!user) return;
        let stopped = false;
        let newestId;
        const load = async () => {
            if (document.hidden) return; // ほかのタブを見ている間は休む
            try {
                const { data } = await axios.get("/notifications/latest");
                if (stopped) return;
                setNotifications(data.notifications);
                setUnread(data.unread);
                // トップ画面の件数を、ベルに合わせる
                window.dispatchEvent(
                    new CustomEvent("notifications-unread", {
                        detail: data.unread,
                    })
                );

                // 新しく届いたら、お知らせの一覧の画面にも伝える
                const id = data.notifications[0]?.id ?? null;
                if (newestId !== undefined && id !== newestId) {
                    window.dispatchEvent(new Event("notifications-arrived"));
                }
                newestId = id;
            } catch (error) {
                // ログインが切れていたら、取り直すのをやめる
                if (error.response?.status === 401) clearInterval(interval);
                else console.error(error);
            }
        };
        const interval = setInterval(load, 5000);
        load();
        window.addEventListener("notifications-changed", load);
        return () => {
            stopped = true;
            clearInterval(interval);
            window.removeEventListener("notifications-changed", load);
        };
    }, [user]);

    // 外を押したときと、Escキーを押したときに閉じる
    useEffect(() => {
        if (!open) return;
        const closeOnOutside = (e) => {
            if (!rootRef.current?.contains(e.target)) setOpen(false);
        };
        const closeOnEscape = (e) => {
            if (e.key !== "Escape") return;
            setOpen(false);
            buttonRef.current?.focus();
        };
        document.addEventListener("pointerdown", closeOnOutside);
        document.addEventListener("keydown", closeOnEscape);
        return () => {
            document.removeEventListener("pointerdown", closeOnOutside);
            document.removeEventListener("keydown", closeOnEscape);
        };
    }, [open]);

    return (
        <div className="lg:relative" ref={rootRef}>
            <button
                type="button"
                ref={buttonRef}
                onClick={() => setOpen(!open)}
                className="p-2.5"
                aria-label={unread > 0 ? `お知らせ（未読${unread}件）` : "お知らせ"}
                aria-expanded={open}
            >
                <span className="relative block">
                    🔔
                    {unread > 0 && (
                        <span className="absolute -top-2 -right-2 bg-red-600 text-white rounded-full text-xs px-1">
                            {unread > 99 ? "99+" : unread}
                        </span>
                    )}
                </span>
            </button>

            {open && (
                <div className="absolute inset-x-4 top-16 z-50 flex max-h-[70vh] flex-col rounded border bg-white shadow-md lg:left-auto lg:right-0 lg:top-auto lg:mt-2 lg:w-80">
                    {notifications.length === 0 ? (
                        <p className="p-4 text-gray-600">お知らせはありません</p>
                    ) : (
                        <ul className="divide-y overflow-y-auto">
                            {notifications.map((n) => (
                                <li key={n.id}>
                                    <NotificationItem
                                        notification={n}
                                        onOpen={() => setOpen(false)}
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                    <Link
                        href="/notifications"
                        onClick={() => setOpen(false)}
                        className="shrink-0 border-t p-3 text-center text-sm text-blue-700 hover:bg-gray-100"
                    >
                        すべてのお知らせを見る →
                    </Link>
                </div>
            )}
        </div>
    );
}
