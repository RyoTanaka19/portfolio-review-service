import { useEffect, useId, useState } from "react";
import { ImagePlus, X } from "lucide-react";

// WebPも受け付けるが、使う人が少ないため案内には書かない
const TYPES = ["image/jpeg", "image/png", "image/webp"];
const MAX_BYTES = 2 * 1024 * 1024;

// 画像を1枚選ぶ欄。押すか、画像をドラッグして入れる
// round：丸く表示する画像（プロフィール）のとき。children：画像を選んでいないときに出す説明
// 外すときは画面から消すだけで、保存した画像は、フォームを送ったときにサーバーで消す
export default function ImageInput({
    id,
    label,
    labelClassName = "mb-2 text-lg font-semibold",
    file,
    savedUrl,
    onChange,
    error,
    round = false,
    children,
}) {
    const inputId = useId();
    const [preview, setPreview] = useState(null);
    const [dragging, setDragging] = useState(false);
    const [localError, setLocalError] = useState("");

    useEffect(() => {
        if (!file) {
            setPreview(null);
            return;
        }
        const url = URL.createObjectURL(file);
        setPreview(url);
        return () => URL.revokeObjectURL(url);
    }, [file]);

    const select = (selected) => {
        if (!selected) return;
        if (!TYPES.includes(selected.type)) {
            setLocalError("JPEG・PNGの画像を選んでください");
        } else if (selected.size > MAX_BYTES) {
            setLocalError("2MBまでの画像を選んでください");
        } else {
            setLocalError("");
            onChange(selected);
        }
    };

    const remove = () => {
        setLocalError("");
        onChange(null);
    };

    const input = (
        <input
            id={inputId}
            type="file"
            accept={TYPES.join(",")}
            onChange={(e) => {
                select(e.target.files[0]);
                e.target.value = ""; // 同じ画像をもう一度選べるようにする
            }}
            className="sr-only"
        />
    );

    const image = preview || savedUrl;
    const message = localError || error;

    return (
        <div
            id={id}
            role="group"
            aria-label={label}
            tabIndex={-1}
            className="focus:outline-none"
        >
            <p className={labelClassName}>{label}</p>

            {image && round ? (
                <div className="flex items-center gap-4">
                    <img
                        src={image}
                        alt="選んだ画像"
                        className="h-24 w-24 shrink-0 rounded-full border border-gray-300 object-cover"
                    />
                    <div className="flex flex-col items-stretch gap-2 text-center text-sm">
                        <label
                            htmlFor={inputId}
                            className="cursor-pointer rounded border border-blue-600 bg-white px-3 py-1.5 text-blue-700 focus-within:ring-2 focus-within:ring-blue-500 hover:bg-blue-50"
                        >
                            画像を変更
                            {input}
                        </label>
                        <button
                            type="button"
                            onClick={remove}
                            className="rounded border border-gray-400 bg-white px-3 py-1.5 text-gray-700 hover:bg-gray-100"
                        >
                            画像を外す
                        </button>
                    </div>
                </div>
            ) : image ? (
                // 一覧のカードと同じ見え方で確認できるようにする
                <div className="relative h-48 w-full max-w-sm">
                    <img
                        src={image}
                        alt="選んだ画像"
                        className="h-full w-full rounded-lg border border-gray-300 object-cover"
                    />
                    <button
                        type="button"
                        onClick={remove}
                        aria-label="画像を外す"
                        className="absolute right-2 top-2 rounded-full bg-black/70 p-2 text-white hover:bg-black"
                    >
                        <X size={18} />
                    </button>
                </div>
            ) : (
                <label
                    htmlFor={inputId}
                    onDragOver={(e) => {
                        e.preventDefault();
                        setDragging(true);
                    }}
                    onDragLeave={() => setDragging(false)}
                    onDrop={(e) => {
                        e.preventDefault();
                        setDragging(false);
                        select(e.dataTransfer.files[0]);
                    }}
                    className={`flex min-h-36 cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed px-4 py-6 text-center focus-within:ring-2 focus-within:ring-blue-500 hover:bg-gray-50 ${
                        dragging
                            ? "border-blue-500 bg-blue-50"
                            : "border-gray-400"
                    }`}
                >
                    <ImagePlus
                        size={28}
                        className="text-gray-500"
                        aria-hidden="true"
                    />
                    <span className="font-medium text-gray-700">
                        <span className="sm:hidden">タップして追加</span>
                        <span className="hidden sm:inline">
                            クリックまたはドラッグで追加
                        </span>
                    </span>
                    <span className="text-sm text-gray-600">
                        JPEG・PNG（2MBまで）
                    </span>
                    {input}
                </label>
            )}

            {message && (
                <p role="alert" className="mt-2 text-sm text-red-600">
                    {message}
                </p>
            )}
            {!image && children}
        </div>
    );
}
