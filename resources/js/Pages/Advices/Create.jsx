import React, { useState } from "react";
import { Head, Link } from "@inertiajs/react";
import AppLayout from "@/Layouts/AppLayout";
import FlashMessage from "@/Components/FlashMessage/FlashMessage";

// 文字数の上限（AdviceController の検証と合わせる）
const LIMITS = {
    service_name: 100,
    description: 1000,
    target_users: 200,
    service_issues: 1000,
};

const FAILED_MESSAGE =
    "うまく答えられませんでした。時間をおいて、もう一度お試しください。";

export default function Create({ remaining: initialRemaining }) {
    const [remaining, setRemaining] = useState(initialRemaining);
    const [form, setForm] = useState({
        service_name: "",
        description: "",
        target_users: "",
        service_issues: "",
    });
    const [advice, setAdvice] = useState("");
    const [loading, setLoading] = useState(false);
    const [errors, setErrors] = useState({});
    const [flashMessage, setFlashMessage] = useState("");
    const [submitError, setSubmitError] = useState("");

    const handleChange = (e) => {
        setForm({ ...form, [e.target.name]: e.target.value });
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        setLoading(true);
        setAdvice("");
        setErrors({});
        setFlashMessage("");
        setSubmitError("");

        try {
            const res = await fetch("/advices", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": document
                        .querySelector('meta[name="csrf-token"]')
                        .getAttribute("content"),
                },
                body: JSON.stringify(form),
            });

            const data = await res.json();

            if (typeof data.remaining === "number") {
                setRemaining(data.remaining);
            }

            if (!res.ok) {
                if (res.status === 422) {
                    setErrors(data.errors || {});
                } else {
                    setSubmitError(data.error || FAILED_MESSAGE);
                }
                return;
            }

            setAdvice(data.advice || "");
            if (data.flashMessage) {
                setFlashMessage(data.flashMessage);
            }
        } catch {
            setSubmitError(FAILED_MESSAGE);
        } finally {
            setLoading(false);
        }
    };

    // 入力欄の下に、エラーと文字数を出す
    const renderNote = (field) => (
        <div className="flex justify-between gap-4 mt-1 text-sm">
            <p className="text-red-500">{errors[field]?.[0]}</p>
            <p className="shrink-0 text-gray-500">
                {form[field].length} / {LIMITS[field]}文字
            </p>
        </div>
    );

    return (
        <AppLayout>
            <Head title="AI相談" />
            <div className="flex-1 flex justify-center bg-gray-50 p-4">
                <div className="w-full max-w-2xl mt-10 bg-white p-8 rounded-lg shadow-md">
                    {/* AI相談タイトル */}
                    <h1 className="text-3xl font-bold text-center text-green-500 mb-6">
                        AI相談
                    </h1>

                    {/* フラッシュメッセージ */}
                    <FlashMessage
                        message={flashMessage}
                        type="success"
                        onClose={() => setFlashMessage("")}
                    />

                    <form onSubmit={handleSubmit} className="space-y-5">
                        {/* サービス名 */}
                        <div className="flex flex-col">
                            <label className="mb-2 font-semibold text-gray-700">
                                サービス名{" "}
                                <span className="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                name="service_name"
                                maxLength={LIMITS.service_name}
                                value={form.service_name}
                                onChange={handleChange}
                                className="w-full border border-gray-300 p-3 rounded focus:outline-none focus:ring-2 focus:ring-blue-400"
                                placeholder="例: アドバイスをしてもらいたいサービス名"
                            />
                            {renderNote("service_name")}
                        </div>

                        {/* サービス概要 */}
                        <div className="flex flex-col">
                            <label className="mb-2 font-semibold text-gray-700">
                                サービス概要{" "}
                                <span className="text-red-500">*</span>
                            </label>
                            <textarea
                                name="description"
                                maxLength={LIMITS.description}
                                value={form.description}
                                onChange={handleChange}
                                className="w-full border border-gray-300 p-3 rounded focus:outline-none focus:ring-2 focus:ring-blue-400"
                                rows={4}
                                placeholder="例: このサービスの特徴や目的"
                            />
                            {renderNote("description")}
                        </div>

                        {/* ターゲットユーザー */}
                        <div className="flex flex-col">
                            <label className="mb-2 font-semibold text-gray-700">
                                ターゲットユーザー{" "}
                                <span className="text-red-500">*</span>
                            </label>
                            <input
                                type="text"
                                name="target_users"
                                maxLength={LIMITS.target_users}
                                value={form.target_users}
                                onChange={handleChange}
                                className="w-full border border-gray-300 p-3 rounded focus:outline-none focus:ring-2 focus:ring-blue-400"
                                placeholder="例: 学生、社会人など"
                            />
                            {renderNote("target_users")}
                        </div>

                        {/* 悩み・相談したいこと */}
                        <div className="flex flex-col">
                            <label className="mb-2 font-semibold text-gray-700">
                                悩み・相談したいこと{" "}
                                <span className="text-red-500">*</span>
                            </label>
                            <textarea
                                name="service_issues"
                                maxLength={LIMITS.service_issues}
                                value={form.service_issues}
                                onChange={handleChange}
                                className="w-full border border-gray-300 p-3 rounded focus:outline-none focus:ring-2 focus:ring-blue-400"
                                rows={4}
                                placeholder="例: サービス改善のアイデアが欲しい"
                            />
                            {renderNote("service_issues")}
                        </div>

                        {submitError && (
                            <p
                                role="alert"
                                className="p-3 bg-red-50 border border-red-200 rounded text-red-600"
                            >
                                {submitError}
                            </p>
                        )}

                        {/* 今日の残り回数（上限のエラーと重ねて出さない） */}
                        {remaining > 0 ? (
                            <p className="text-center text-gray-700">
                                今日はあと{remaining}回使えます
                            </p>
                        ) : (
                            !submitError && (
                                <p className="text-center text-gray-700">
                                    今日の回数の上限になりました。明日またお試しください。
                                </p>
                            )
                        )}

                        <button
                            type="submit"
                            className="w-full py-3 bg-green-500 text-white font-semibold rounded hover:bg-green-600 transition-colors duration-200 flex items-center justify-center disabled:bg-gray-400 disabled:hover:bg-gray-400"
                            disabled={loading || remaining <= 0}
                        >
                            {loading && (
                                <svg
                                    className="animate-spin h-5 w-5 mr-2 text-white"
                                    xmlns="http://www.w3.org/2000/svg"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <circle
                                        className="opacity-25"
                                        cx="12"
                                        cy="12"
                                        r="10"
                                        stroke="currentColor"
                                        strokeWidth="4"
                                    ></circle>
                                    <path
                                        className="opacity-75"
                                        fill="currentColor"
                                        d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"
                                    ></path>
                                </svg>
                            )}
                            {loading ? "AI生成中..." : "アドバイスをもらう"}
                        </button>
                    </form>

                    {/* AIからのアドバイス */}
                    {advice && (
                        <div className="mt-8 p-6 bg-gray-100 border-l-4 border-blue-500 rounded shadow-sm whitespace-pre-line">
                            <h2 className="text-xl font-bold mb-2 text-green-600">
                                AIからのアドバイス
                            </h2>
                            <p className="text-gray-700">{advice}</p>
                        </div>
                    )}

                    <div className="mt-6 text-center">
                        <Link
                            href="/advices"
                            className="text-green-500 hover:underline font-semibold"
                        >
                            過去のアドバイス一覧を見る
                        </Link>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
