import { useEffect, useId, useRef, useState } from "react";

// 削除の前に確かめるモーダル
// onDelete で失敗したときは、画面に出す文を Error にして投げる（モーダルの中に出す）
export default function DeleteDialog({ title, children, onDelete, onClose }) {
    const dialogRef = useRef(null);
    const titleId = useId();
    const [deleting, setDeleting] = useState(false);
    const [error, setError] = useState("");

    useEffect(() => {
        dialogRef.current.showModal();
    }, []);

    const handleDelete = async () => {
        setDeleting(true);
        setError("");
        try {
            await onDelete();
            dialogRef.current.close();
        } catch (err) {
            setError(err.message);
            setDeleting(false);
        }
    };

    return (
        <dialog
            ref={dialogRef}
            aria-labelledby={titleId}
            onClose={onClose}
            // 削除中は Esc キーで閉じられないようにする
            onCancel={(e) => deleting && e.preventDefault()}
            className="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border-2 border-red-600 bg-white p-6 text-left backdrop:bg-black/50"
        >
            <h2 id={titleId} className="text-lg font-bold text-red-700">
                {title}
            </h2>
            <div className="mt-2 break-words text-sm leading-relaxed text-gray-600">
                {children}
            </div>

            {error && (
                <p
                    role="alert"
                    className="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700"
                >
                    {error}
                </p>
            )}

            {/* 間違って消さないよう、最初はキャンセルを選んだ状態になる（先に置いたボタンが選ばれる） */}
            <div className="mt-6 flex justify-end gap-3">
                <button
                    type="button"
                    onClick={() => dialogRef.current.close()}
                    disabled={deleting}
                    className="rounded border border-gray-400 bg-white px-4 py-2 text-gray-700 hover:bg-gray-100 disabled:opacity-50"
                >
                    キャンセル
                </button>
                <button
                    type="button"
                    onClick={handleDelete}
                    disabled={deleting}
                    className="rounded bg-red-600 px-4 py-2 text-white hover:bg-red-700 disabled:opacity-50"
                >
                    {deleting ? "削除しています..." : "削除する"}
                </button>
            </div>
        </dialog>
    );
}
