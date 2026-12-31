import React, { useId, useState } from "react";
import { router } from "@inertiajs/react";
import UserAutocomplete from "@/Components/AutoComplete/UserAutoComplete";

export default function PortfolioSearch({
    allTags = [],
    filters = {},
    total, // 全ページを合わせた件数
    searched, // 検索ボタンを押したあとの画面かどうか
    setPortfolioList,
    setPagination,
}) {
    const [userNameFilter, setUserNameFilter] = useState(
        filters.user_name || ""
    );
    const [tagFilter, setTagFilter] = useState(filters.tag || "");
    const [searching, setSearching] = useState(false); // 検索中フラグを追加

    const tagId = useId();

    // 検索ボタンでも、Enterキーでも検索できる
    const handleSearch = (e) => {
        e.preventDefault();
        setSearching(true); // 検索中に設定

        router.get(
            route("portfolios.search"),
            { user_name: userNameFilter, tag: tagFilter },
            {
                preserveState: true,
                onSuccess: (page) => {
                    const props = page.props.portfolios;
                    setPortfolioList(props.data || []);
                    setPagination({
                        current_page: props.current_page,
                        last_page: props.last_page,
                        next_page_url: props.next_page_url,
                        prev_page_url: props.prev_page_url,
                        total: props.total,
                        filters: { user_name: userNameFilter, tag: tagFilter },
                    });
                },
                onFinish: () => setSearching(false), // 失敗したときも解除する
            }
        );
    };

    return (
        <div className="w-full max-w-3xl mx-auto">
            <form
                onSubmit={handleSearch}
                className="grid grid-cols-1 md:grid-cols-[1fr_1fr_auto] gap-4 items-end"
            >
                {/* タグ検索 */}
                <div className="flex flex-col">
                    <label
                        htmlFor={tagId}
                        className="text-sm font-medium mb-1"
                    >
                        タグで検索
                    </label>
                    <select
                        id={tagId}
                        value={tagFilter}
                        onChange={(e) => setTagFilter(e.target.value)}
                        className="border px-3 py-2 rounded focus:outline-none focus:ring-2 focus:ring-blue-400"
                    >
                        <option value="">タグを選択</option>
                        {allTags.map((tag, idx) => (
                            <option key={idx} value={tag}>
                                {tag}
                            </option>
                        ))}
                    </select>
                </div>

                {/* ユーザー名検索 */}
                <UserAutocomplete
                    userNameFilter={userNameFilter}
                    setUserNameFilter={setUserNameFilter}
                />

                {/* 検索・クリアのボタン */}
                <div className="flex items-center gap-3 mt-2 md:mt-0">
                    <button
                        type="submit"
                        className="flex-1 md:flex-none px-6 py-2 bg-purple-500 text-white rounded hover:bg-purple-600 transition"
                    >
                        検索
                    </button>
                    {/* 検索結果が出るまでは押せない。押すと、条件のない元の一覧に戻る */}
                    <button
                        type="button"
                        onClick={() => router.get(route("portfolios.index"))}
                        disabled={!searched || searching}
                        className="flex-1 md:flex-none px-6 py-2 border border-gray-400 bg-white text-gray-700 rounded hover:bg-gray-100 transition disabled:cursor-not-allowed disabled:border-gray-200 disabled:bg-gray-100 disabled:text-gray-400"
                    >
                        クリア
                    </button>
                </div>
            </form>

            {/* 検索結果（検索したときだけ表示） */}
            {(searching || searched) && (
                <h2 className="mt-6 text-center text-xl font-bold text-purple-500">
                    {searching ? "検索中..." : `検索結果：${total}件`}
                </h2>
            )}
        </div>
    );
}
