import { useEffect, useId, useRef, useState } from "react";
import { router } from "@inertiajs/react";
import { backGuard } from "@/backGuard";

// 入力した内容を保存しないまま離れようとしたとき、確かめるモーダル
// dirty：保存していない変更があるか。sendingRef：フォームを送っている間は true（確かめない）
export default function LeaveGuard({ dirty, sendingRef }) {
    const dialogRef = useRef(null);
    const titleId = useId();
    const dirtyRef = useRef(dirty);
    dirtyRef.current = dirty;
    const leaving = useRef(false); // 「移動する」を押したあとは、もう確かめない
    const trapped = useRef(false); // ブラウザの「戻る」を受け止める履歴を足してあるか
    const [leave, setLeave] = useState(null); // 「移動する」を押したときに行うこと

    // リンクやログアウトなど、画面の中での移動
    useEffect(
        () =>
            router.on("before", (event) => {
                if (!dirtyRef.current || leaving.current || sendingRef.current) {
                    return;
                }
                event.preventDefault();
                const { visit } = event.detail;
                setLeave(() => () => router.visit(visit.url, visit));
            }),
        [sendingRef]
    );

    // タブを閉じる・読み込み直す（文はブラウザが決めるため、変えられない）
    useEffect(() => {
        if (!dirty) return;
        const handler = (event) => {
            if (!leaving.current) event.preventDefault();
        };
        window.addEventListener("beforeunload", handler);
        return () => window.removeEventListener("beforeunload", handler);
    }, [dirty]);

    // ブラウザの「戻る」は止められないため、同じ画面の履歴を1つ足し、そこへ戻ったところで確かめる
    useEffect(() => {
        const trap = () => {
            window.history.pushState(window.history.state, "");
            trapped.current = true;
        };
        if (dirty && !trapped.current) trap();

        backGuard.handler = (event) => {
            if (!trapped.current) return;
            event.stopImmediatePropagation(); // 画面を作り直させない（入力が消えるため）
            trapped.current = false;

            if (!dirtyRef.current) {
                window.history.back();
                return;
            }
            trap();
            setLeave(() => () => {
                trapped.current = false;
                window.history.go(-2);
            });
        };
        return () => {
            backGuard.handler = null;
        };
    }, [dirty]);

    useEffect(() => {
        if (leave) dialogRef.current.showModal();
    }, [leave]);

    // 閉じた直後にまた「戻る」を押しても、次に開いたモーダルまで閉じないよう、すぐに片づける
    const close = () => {
        dialogRef.current.close();
        setLeave(null);
    };

    if (!leave) return null;

    return (
        <dialog
            ref={dialogRef}
            aria-labelledby={titleId}
            onClose={() => setLeave(null)}
            className="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border-2 border-blue-600 bg-white p-6 text-left backdrop:bg-black/50"
        >
            <h2 id={titleId} className="text-lg font-bold text-gray-900">
                入力した内容が保存されていません
            </h2>
            <p className="mt-2 text-sm leading-relaxed text-gray-600">
                このまま移動すると、入力した内容は消えます。
            </p>
            <div className="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    onClick={close}
                    className="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700"
                >
                    入力を続ける
                </button>
                <button
                    type="button"
                    onClick={() => {
                        leaving.current = true;
                        close();
                        leave();
                    }}
                    className="rounded border border-gray-400 bg-white px-4 py-2 text-gray-700 hover:bg-gray-100"
                >
                    移動する
                </button>
            </div>
        </dialog>
    );
}
