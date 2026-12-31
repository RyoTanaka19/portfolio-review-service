// Components/AutoComplete/User.jsx
import React, { useId, useRef, useState } from "react";
import axios from "axios";

export default function UserAutocomplete({
    userNameFilter,
    setUserNameFilter,
}) {
    const [suggestions, setSuggestions] = useState([]);
    const inputId = useId();
    const latest = useRef(0); // 最後の問い合わせの番号

    // 候補を閉じる（あとから届いた候補も出さない）
    const closeSuggestions = () => {
        latest.current++;
        setSuggestions([]);
    };

    // ユーザー候補取得
    const fetchUserSuggestions = async (query) => {
        if (!query) {
            closeSuggestions();
            return;
        }
        const current = ++latest.current;
        try {
            const res = await axios.get("/autocomplete/users", {
                params: { query },
            });
            if (current === latest.current) setSuggestions(res.data);
        } catch (err) {
            console.error("ユーザー候補取得エラー:", err);
            if (current === latest.current) setSuggestions([]);
        }
    };

    const handleUserInput = (e) => {
        const value = e.target.value;
        setUserNameFilter(value);
        fetchUserSuggestions(value);
    };

    return (
        <div className="flex flex-col relative">
            <label htmlFor={inputId} className="text-sm font-medium mb-1">
                ユーザー名で検索
            </label>
            <input
                id={inputId}
                type="text"
                placeholder="例: Tanaka"
                value={userNameFilter}
                onChange={handleUserInput}
                onBlur={closeSuggestions}
                onKeyDown={(e) => {
                    // 日本語の変換を決める Enter では閉じない
                    if (e.key === "Enter" && !e.nativeEvent.isComposing) {
                        closeSuggestions();
                    }
                }}
                className="border px-3 py-2 rounded focus:outline-none focus:ring-2 focus:ring-blue-400"
            />
            {suggestions.length > 0 && (
                <ul className="absolute top-full mt-2 z-10 bg-white border w-full max-h-48 overflow-y-auto shadow rounded">
                    {suggestions.map((user) => (
                        <li
                            key={user.id}
                            className="px-3 py-2 hover:bg-gray-100 cursor-pointer"
                            // 押した瞬間に入力欄から離れて、候補が閉じるのを防ぐ
                            onMouseDown={(e) => e.preventDefault()}
                            onClick={() => {
                                setUserNameFilter(user.name);
                                closeSuggestions();
                            }}
                        >
                            {user.name}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
