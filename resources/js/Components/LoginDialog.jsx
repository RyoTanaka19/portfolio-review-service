import { useEffect, useId, useRef } from "react";
import { Link } from "@inertiajs/react";

// ログインが必要だと知らせるモーダル（ログインか新規登録をすると、その作品の画面を開く）
export default function LoginDialog({ title, portfolioId, onClose, children }) {
    const dialogRef = useRef(null);
    const loginRef = useRef(null);
    const titleId = useId();

    useEffect(() => {
        dialogRef.current.showModal();
        loginRef.current.focus(); // 何もしないと、先に置いた「新規登録」が選ばれる
    }, []);

    return (
        <dialog
            ref={dialogRef}
            aria-labelledby={titleId}
            onClose={onClose}
            className="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border-2 border-blue-600 bg-white p-6 text-left backdrop:bg-black/50"
        >
            <h2 id={titleId} className="text-lg font-bold text-gray-900 [word-break:auto-phrase]">
                {title}
            </h2>
            <p className="mt-2 text-sm leading-relaxed text-gray-600 [word-break:auto-phrase]">
                {children}
            </p>
            <p className="mt-4 text-sm text-gray-600">
                はじめての方は{" "}
                <Link
                    href={route("register", { portfolio: portfolioId })}
                    className="text-blue-600 hover:underline"
                >
                    新規登録
                </Link>
            </p>
            <div className="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    onClick={() => dialogRef.current.close()}
                    className="rounded border border-gray-400 bg-white px-4 py-2 text-gray-700 hover:bg-gray-100"
                >
                    閉じる
                </button>
                <Link
                    ref={loginRef}
                    href={route("login", { portfolio: portfolioId })}
                    className="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700"
                >
                    ログインする
                </Link>
            </div>
        </dialog>
    );
}
