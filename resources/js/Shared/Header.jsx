import { Link, usePage, router } from "@inertiajs/react";
import { useState, useEffect, useRef } from "react";
import { ChevronDown, Menu, X } from "lucide-react";
import NotificationDropdown from "../Components/Notification/NotificationDropdown";

export default function Header() {
    const { auth = {}, nav = [], url } = usePage().props;
    const [currentUser, setCurrentUser] = useState(auth?.user || null);
    const [dropdownOpen, setDropdownOpen] = useState(false); // ユーザードロップダウン
    const dropdownRef = useRef(null);
    const dropdownButtonRef = useRef(null);
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false); // ハンバーガーメニュー

    // トップ画面でログアウトしても前の表示が残らないよう、画面を作り直す
    const handleLogout = () =>
        router.post(route("logout"), {}, { preserveState: false });

    const isActive = (href) => {
        try {
            const path = new URL(href, window.location.origin).pathname;
            return path === new URL(url, window.location.origin).pathname;
        } catch {
            return href === url;
        }
    };

    useEffect(() => {
        const handler = (e) => setCurrentUser(e.detail);
        window.addEventListener("user-updated", handler);
        return () => window.removeEventListener("user-updated", handler);
    }, []);

    // メニューの外を押したときと、Escキーを押したときに閉じる
    useEffect(() => {
        if (!dropdownOpen) return;

        const closeOnOutside = (e) => {
            if (!dropdownRef.current?.contains(e.target)) {
                setDropdownOpen(false);
            }
        };
        const closeOnEscape = (e) => {
            if (e.key === "Escape") {
                setDropdownOpen(false);
                dropdownButtonRef.current?.focus();
            }
        };
        document.addEventListener("pointerdown", closeOnOutside);
        document.addEventListener("keydown", closeOnEscape);
        return () => {
            document.removeEventListener("pointerdown", closeOnOutside);
            document.removeEventListener("keydown", closeOnEscape);
        };
    }, [dropdownOpen]);

    return (
        <header className="sticky top-0 z-50 border-b bg-white/80 backdrop-blur">
            <div className="px-4 lg:px-6 h-16 flex items-center justify-between">
                {/* 左側：ロゴ */}
                <div className="flex-1">
                    <Link
                        href="/"
                        className="font-bold text-lg text-purple-600"
                    >
                        PortfolioReview
                    </Link>
                </div>

                {currentUser && (
                    <div className="flex items-center gap-4 mr-1.5">
                        <NotificationDropdown user={currentUser} />
                    </div>
                )}

                {/* ハンバーガーメニュー（スマホ・タブレット） */}
                <div className="lg:hidden flex items-center">
                    <button
                        onClick={() => setMobileMenuOpen(!mobileMenuOpen)}
                        className="text-gray-700 hover:text-gray-900"
                        aria-label="メニュー"
                        aria-expanded={mobileMenuOpen}
                    >
                        {mobileMenuOpen ? <X size={24} /> : <Menu size={24} />}
                    </button>
                </div>

                {/* PCナビゲーション */}
                <nav className="hidden lg:flex items-center gap-4 whitespace-nowrap">
                    {nav.map((item) => (
                        <Link
                            key={item.href}
                            href={item.href}
                            aria-current={
                                isActive(item.href) ? "page" : undefined
                            }
                            className={`text-sm hover:underline ${
                                isActive(item.href)
                                    ? "font-semibold"
                                    : "text-gray-600"
                            }`}
                        >
                            {item.label}
                        </Link>
                    ))}

                    {currentUser ? (
                        <>
                            <Link
                                href="/portfolios/create"
                                className="px-3 py-1 bg-blue-500 text-white rounded hover:bg-blue-600 text-sm"
                            >
                                投稿
                            </Link>
                            <Link
                                href="/portfolios"
                                className="px-3 py-1 bg-purple-500 text-white rounded hover:bg-purple-600 text-sm"
                            >
                                ポートフォリオ一覧
                            </Link>
                            <Link
                                href="/review/rankings/total"
                                className="px-3 py-1 bg-orange-500 text-white rounded hover:bg-orange-600 text-sm"
                            >
                                ランキング
                            </Link>
                            <Link
                                href={route("bookmarks.index")}
                                className="px-3 py-1 bg-yellow-500 text-white rounded hover:bg-yellow-600 text-sm"
                            >
                                お気に入り
                            </Link>

                            {/* ユーザードロップダウン */}
                            <div className="relative" ref={dropdownRef}>
                                <button
                                    type="button"
                                    ref={dropdownButtonRef}
                                    onClick={() =>
                                        setDropdownOpen(!dropdownOpen)
                                    }
                                    aria-expanded={dropdownOpen}
                                    className="flex max-w-48 items-center gap-1 rounded border border-gray-400 bg-white px-3 py-1 text-sm font-medium text-gray-700 hover:bg-gray-100"
                                >
                                    <span className="truncate">
                                        {currentUser.name}
                                    </span>
                                    <ChevronDown
                                        size={16}
                                        aria-hidden="true"
                                        className={`shrink-0 transition-transform ${
                                            dropdownOpen ? "rotate-180" : ""
                                        }`}
                                    />
                                </button>
                                {dropdownOpen && (
                                    <div
                                        onClick={() => setDropdownOpen(false)}
                                        className="absolute right-0 mt-2 w-48 bg-white border rounded shadow-md z-10"
                                    >
                                        <Link
                                            href={route(
                                                "profile.show",
                                                currentUser.id
                                            )}
                                            className="block px-4 py-2 text-gray-700 hover:bg-gray-100"
                                        >
                                            マイページ
                                        </Link>
                                        <Link
                                            href="/profile"
                                            className="block px-4 py-2 text-gray-700 hover:bg-gray-100"
                                        >
                                            プロフィール編集
                                        </Link>
                                        <button
                                            onClick={handleLogout}
                                            className="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100"
                                        >
                                            ログアウト
                                        </button>
                                    </div>
                                )}
                            </div>
                        </>
                    ) : (
                        <>
                            <Link
                                href={route("portfolios.index")}
                                className="px-3 py-1 bg-purple-500 text-white rounded hover:bg-purple-600 text-sm"
                            >
                                ポートフォリオ一覧
                            </Link>
                            <Link
                                href={route("login")}
                                className="px-3 py-1 bg-blue-500 text-white rounded hover:bg-blue-600 text-sm"
                            >
                                ログイン
                            </Link>
                            <Link
                                href={route("register")}
                                className="px-3 py-1 bg-green-500 text-white rounded hover:bg-green-600 text-sm"
                            >
                                新規登録
                            </Link>
                        </>
                    )}
                </nav>
            </div>

            {/* モバイルメニュー */}
            {mobileMenuOpen && (
                <div className="lg:hidden bg-white border-t shadow-md">
                    <div className="flex flex-col px-4 py-2 space-y-2">
                        {nav.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                onClick={() => setMobileMenuOpen(false)}
                                className={`text-sm hover:underline ${
                                    isActive(item.href)
                                        ? "font-semibold"
                                        : "text-gray-600"
                                }`}
                            >
                                {item.label}
                            </Link>
                        ))}

                        {currentUser ? (
                            <>
                                <Link
                                    href="/portfolios/create"
                                    className="px-3 py-1 bg-blue-500 text-white rounded hover:bg-blue-600 text-sm"
                                    onClick={() => setMobileMenuOpen(false)}
                                >
                                    投稿
                                </Link>
                                <Link
                                    href="/portfolios"
                                    className="px-3 py-1 bg-purple-500 text-white rounded hover:bg-purple-600 text-sm"
                                    onClick={() => setMobileMenuOpen(false)}
                                >
                                    ポートフォリオ一覧
                                </Link>
                                <Link
                                    href="/review/rankings/total"
                                    className="px-3 py-1 bg-orange-500 text-white rounded hover:bg-orange-600 text-sm"
                                    onClick={() => setMobileMenuOpen(false)}
                                >
                                    ランキング
                                </Link>
                                <Link
                                    href={route("bookmarks.index")}
                                    className="px-3 py-1 bg-yellow-500 text-white rounded hover:bg-yellow-600 text-sm"
                                    onClick={() => setMobileMenuOpen(false)}
                                >
                                    お気に入り
                                </Link>
                                <Link
                                    href={route("profile.show", currentUser.id)}
                                    className="px-3 py-1 text-gray-700 hover:bg-gray-100 rounded"
                                    onClick={() => setMobileMenuOpen(false)}
                                >
                                    マイページ
                                </Link>
                                <Link
                                    href="/profile"
                                    className="px-3 py-1 text-gray-700 hover:bg-gray-100 rounded"
                                    onClick={() => setMobileMenuOpen(false)}
                                >
                                    プロフィール編集
                                </Link>
                                <button
                                    onClick={() => {
                                        handleLogout();
                                        setMobileMenuOpen(false);
                                    }}
                                    className="w-full text-left px-3 py-1 text-gray-700 hover:bg-gray-100 rounded"
                                >
                                    ログアウト
                                </button>
                            </>
                        ) : (
                            <>
                                <Link
                                    href={route("portfolios.index")}
                                    className="px-3 py-1 bg-purple-500 text-white rounded hover:bg-purple-600 text-sm"
                                    onClick={() => setMobileMenuOpen(false)}
                                >
                                    ポートフォリオ一覧
                                </Link>
                                <Link
                                    href={route("login")}
                                    className="px-3 py-1 bg-blue-500 text-white rounded hover:bg-blue-600 text-sm"
                                    onClick={() => setMobileMenuOpen(false)}
                                >
                                    ログイン
                                </Link>
                                <Link
                                    href={route("register")}
                                    className="px-3 py-1 bg-green-500 text-white rounded hover:bg-green-600 text-sm"
                                    onClick={() => setMobileMenuOpen(false)}
                                >
                                    新規登録
                                </Link>
                            </>
                        )}
                    </div>
                </div>
            )}
        </header>
    );
}
