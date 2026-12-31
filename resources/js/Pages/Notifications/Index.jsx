import { useEffect, useState } from "react";
import { Head, router } from "@inertiajs/react";
import axios from "axios";
import AppLayout from "@/Layouts/AppLayout";
import Pagination from "@/Components/Pagination/Pagination";
import NotificationItem, {
    notifyChanged,
} from "@/Components/Notification/NotificationItem";

// お知らせの一覧（読んだものも残す）
export default function Index({ notifications, unread, pagination }) {
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState("");

    // 「戻る」で開いたとき・読んだとき・新しく届いたときに、今の内容にする
    useEffect(() => {
        const reload = () => router.reload();
        const events = ["notifications-changed", "notifications-arrived"];
        reload();
        events.forEach((name) => window.addEventListener(name, reload));
        return () =>
            events.forEach((name) => window.removeEventListener(name, reload));
    }, []);

    const readAll = async () => {
        setSaving(true);
        setError("");
        try {
            await axios.patch("/notifications/read-all");
            notifyChanged();
        } catch {
            setError(
                "既読にできませんでした。時間をおいて、もう一度お試しください。"
            );
        } finally {
            setSaving(false);
        }
    };

    return (
        <AppLayout>
            <Head title="お知らせ" />
            <div className="mx-auto max-w-3xl px-4 py-10">
                <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-2xl font-bold text-gray-800 sm:text-3xl">
                        お知らせ
                    </h1>
                    {notifications.length > 0 && (
                        <button
                            type="button"
                            onClick={readAll}
                            disabled={saving || unread === 0}
                            className="rounded border border-gray-400 bg-white px-4 py-2 text-sm text-gray-700 enabled:hover:bg-gray-100 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            すべて既読にする
                        </button>
                    )}
                </div>

                {error && (
                    <p
                        role="alert"
                        className="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700"
                    >
                        {error}
                    </p>
                )}

                {notifications.length === 0 ? (
                    <p className="rounded-lg bg-white p-10 text-center text-gray-600 shadow">
                        お知らせはありません
                    </p>
                ) : (
                    <ul className="divide-y overflow-hidden rounded-lg bg-white shadow">
                        {notifications.map((n) => (
                            <li key={n.id}>
                                <NotificationItem notification={n} />
                            </li>
                        ))}
                    </ul>
                )}

                {pagination.last_page > 1 && (
                    <Pagination
                        pagination={pagination}
                        onPageChange={(page) =>
                            router.get("/notifications", { page })
                        }
                    />
                )}
            </div>
        </AppLayout>
    );
}
