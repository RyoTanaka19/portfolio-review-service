import React, { useEffect, useState, useRef } from "react";
import axios from "axios";

/**
 * props:
 *  - value: [{id, name}, ...] (初期選択タグ)
 *  - onChange: function(selectedTagsArray)
 *  - inputProps: 入力欄に渡す設定（id・枠の見た目・エラーとの結びつけ）
 */
export default function TagsInput({ value = [], onChange, inputProps = {} }) {
    const [allTags, setAllTags] = useState([]);
    const [selected, setSelected] = useState(value);
    const [query, setQuery] = useState("");
    const [open, setOpen] = useState(false);
    const rootRef = useRef(null);

    // ポートフォリオ用タグ専用のAPIを使用
    const tagsIndexUrl =
        typeof route === "function"
            ? route("tags.portfolioTags")
            : "/tags/portfolio";

    const fetchTags = async () => {
        try {
            const response = await axios.get(tagsIndexUrl);
            const data = response.data;

            if (Array.isArray(data.tags)) setAllTags(data.tags);
            else console.error("タグ配列が取得できませんでした");
        } catch (error) {
            console.error("タグ取得エラー:", error);
        }
    };

    useEffect(() => {
        fetchTags();
    }, []);

    useEffect(() => {
        setSelected(value);
    }, [value]);

    useEffect(() => {
        onChange && onChange(selected);
    }, [selected]);

    // クリック外でドロップダウンを閉じる
    useEffect(() => {
        const onDoc = (e) => {
            if (!rootRef.current) return;
            if (!rootRef.current.contains(e.target)) setOpen(false);
        };
        document.addEventListener("click", onDoc);
        return () => document.removeEventListener("click", onDoc);
    }, []);

    // ドロップダウンに表示するタグをフィルタ
    const filtered = allTags
        .filter((t) => !selected.some((s) => s.name === t.name)) // 編集のとき、選択済みのタグにはidがない
        .filter((t) =>
            query ? t.name.toLowerCase().includes(query.toLowerCase()) : true
        );

    // タグ選択
    const toggleTag = (tag) => {
        if (!selected.some((s) => s.name === tag.name)) {
            setSelected([...selected, tag]);
        }
        setQuery("");
        setOpen(false);
    };

    // タグ削除
    const removeTag = (tag) => {
        setSelected(selected.filter((s) => s.name !== tag.name));
    };

    return (
        <div
            ref={rootRef}
            className="relative"
            onKeyDown={(e) => e.key === "Escape" && setOpen(false)}
            // キーボードでほかの欄へ移ったときに閉じる（移り先が分からないときは、候補を押せるように閉じない）
            onBlur={(e) => {
                if (
                    e.relatedTarget &&
                    !e.currentTarget.contains(e.relatedTarget)
                ) {
                    setOpen(false);
                }
            }}
        >
            {/* 選択済みタグ */}
            <div className="flex flex-wrap gap-2 mb-2">
                {selected.map((tag) => (
                    <span
                        key={tag.id || tag.name}
                        className="inline-flex items-center bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-sm"
                    >
                        {tag.name}
                        <button
                            type="button"
                            onClick={() => removeTag(tag)}
                            className="ml-2 text-sm leading-none"
                            aria-label={`${tag.name}を外す`}
                        >
                            ×
                        </button>
                    </span>
                ))}
            </div>

            {/* 入力欄 */}
            <input
                value={query}
                onChange={(e) => {
                    setQuery(e.target.value);
                    setOpen(true);
                }}
                // エラーのときは、候補でエラーの文を隠さないよう、押すか文字を入れるまで開かない
                onFocus={() => !inputProps["aria-invalid"] && setOpen(true)}
                onClick={() => setOpen(true)}
                onKeyDown={(e) => {
                    // Enterで投稿せず、同じ名前のタグか、候補の一番上を選ぶ（日本語の変換中のEnterは除く）
                    if (e.key !== "Enter" || e.nativeEvent.isComposing) return;
                    e.preventDefault();
                    if (!query || filtered.length === 0) return;
                    const name = query.trim().toLowerCase();
                    toggleTag(
                        filtered.find((t) => t.name.toLowerCase() === name) ??
                            filtered[0]
                    );
                }}
                placeholder="タグを選択"
                {...inputProps}
            />

            {/* ドロップダウン */}
            {open && filtered.length >= 0 && (
                <div className="absolute z-50 w-full bg-white border rounded mt-1 max-h-48 overflow-auto shadow">
                    {filtered.length === 0 ? (
                        <div className="px-3 py-2 text-gray-500">
                            タグはありません
                        </div>
                    ) : (
                        filtered.map((t) => (
                            <button
                                key={t.id}
                                type="button"
                                onClick={() => toggleTag(t)}
                                className="w-full text-left px-3 py-2 hover:bg-gray-100"
                            >
                                {t.name}
                            </button>
                        ))
                    )}
                </div>
            )}
        </div>
    );
}
