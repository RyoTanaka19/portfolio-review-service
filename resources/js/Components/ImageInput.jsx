import { useEffect, useId, useState } from "react";
import { ImagePlus, X } from "lucide-react";

// WebPも受け付けるが、使う人が少ないため案内には書かない
const TYPES = ["image/jpeg", "image/png", "image/webp"];
const MAX_BYTES = 2 * 1024 * 1024;

// 画像を1枚選ぶ欄。押すか、画像をドラッグして入れる
// 「×」では画面から外すだけで、保存した画像は、フォームを送ったときにサーバーで消す
export default function ImageInput({ label, file, savedUrl, onChange, error }) {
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

    const image = preview || savedUrl;
    const message = localError || error;

    return (
        <div>
            <p className="mb-2 text-lg font-semibold">{label}</p>

            {image ? (
                // 一覧のカードと同じ見え方で確認できるようにする
                <div className="relative h-48 w-full max-w-sm overflow-hidden rounded-lg border border-gray-300">
                    <img
                        src={image}
                        alt="選んだ画像"
                        className="h-full w-full object-cover"
                    />
                    <button
                        type="button"
                        onClick={() => {
                            setLocalError("");
                            onChange(null);
                        }}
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
                        クリックまたはドラッグで追加
                    </span>
                    <span className="text-sm text-gray-600">
                        JPEG・PNG（2MBまで）
                    </span>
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
                </label>
            )}

            {message && (
                <p role="alert" className="mt-2 text-sm text-red-600">
                    {message}
                </p>
            )}
            {!image && (
                <p className="mt-2 text-sm leading-relaxed text-gray-600">
                    選ばなくても投稿できます。
                    <br />
                    その場合は、作品のサイトに設定されている画像（SNSにURLを貼ったときに出る画像）を自動で表示します。
                </p>
            )}
        </div>
    );
}
