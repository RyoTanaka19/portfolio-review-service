import React, { useEffect, useState } from "react";
import { Check, CircleAlert } from "lucide-react";

const DISPLAY_MS = 5000;
// 右へ滑って消える時間（tailwind.config.js の flash-out の0.8秒より少し長くし、滑り終わってから消す）
const LEAVE_MS = 850;

// 「ログインしました」などのお知らせを、ヘッダーの下の右側にしばらく表示する
export default function FlashMessage({ message, type = "success", onClose }) {
    const [leaving, setLeaving] = useState(false); // 右へ滑って消えている途中か

    // 新しいお知らせは、はじめから表示し直す
    useEffect(() => setLeaving(false), [message]);

    useEffect(() => {
        if (!message) return;

        const timer = leaving
            ? setTimeout(() => {
                  setLeaving(false);
                  onClose();
              }, LEAVE_MS)
            : setTimeout(() => setLeaving(true), DISPLAY_MS);

        return () => clearTimeout(timer);
    }, [message, leaving]);

    if (!message) return null;

    const isError = type === "error";
    const Icon = isError ? CircleAlert : Check;

    return (
        <div
            role={isError ? "alert" : "status"}
            className="pointer-events-none fixed right-4 top-20 z-40 !m-0 max-w-[calc(100vw-2rem)]"
        >
            <div
                key={message}
                className={`pointer-events-auto flex items-center gap-3 rounded-xl py-1 pl-4 pr-1 text-sm font-bold text-white shadow-lg motion-reduce:animate-none ${
                    isError ? "bg-red-600" : "bg-[#1f7352]"
                } ${leaving ? "animate-flash-out" : "animate-flash-in"}`}
            >
                <Icon
                    className="h-5 w-5 shrink-0"
                    strokeWidth={2.5}
                    aria-hidden="true"
                />
                <p>{message}</p>
                <button
                    type="button"
                    onClick={() => setLeaving(true)}
                    aria-label="お知らせを閉じる"
                    className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-lg hover:bg-white/15"
                >
                    <span aria-hidden="true">×</span>
                </button>
            </div>
        </div>
    );
}
