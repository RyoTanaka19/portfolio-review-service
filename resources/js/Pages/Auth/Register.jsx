import Checkbox from "@/Components/Checkbox";
import InputError from "@/Components/InputError";
import InputLabel from "@/Components/InputLabel";
import PrimaryButton from "@/Components/PrimaryButton";
import TermsLinks from "@/Components/TermsLinks";
import PasswordInput from "@/Components/PasswordInput";
import TextInput from "@/Components/TextInput";
import AppLayout from "@/Layouts/AppLayout";
import { Head, Link, useForm } from "@inertiajs/react";
import FlashMessage from "@/Components/FlashMessage/FlashMessage";
import React from "react";

export default function Register({ status }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: "",
        email: "",
        password: "",
        password_confirmation: "",
        terms: false,
    });

    const [flashMessage, setFlashMessage] = React.useState(status || "");

    // 必須の項目がすべて入力されるまで、登録ボタンを押せないようにする
    const canSubmit =
        data.name.trim() !== "" &&
        data.email.trim() !== "" &&
        data.password !== "" &&
        data.password_confirmation !== "" &&
        data.terms;

    const submit = (e) => {
        e.preventDefault();
        post(route("register"), {
            onFinish: () => reset("password", "password_confirmation"),
        });
    };

    return (
        <AppLayout>
            <Head title="新規登録" />

            <div className="auth-screen flex min-h-screen items-center justify-center bg-purple-50 py-12 px-4 sm:px-6 lg:px-8">
                <div className="w-full max-w-md lg:max-w-xl space-y-8">
                    {/* フラッシュメッセージ */}
                    {flashMessage && (
                        <FlashMessage
                            message={flashMessage}
                            type="success"
                            onClose={() => setFlashMessage("")}
                        />
                    )}

                    <div className="auth-card bg-white shadow-md rounded-lg px-8 py-10 lg:px-12">
                        <h2 className="text-2xl font-bold text-center text-green-500 mb-6">
                            新規登録
                        </h2>

                        <form onSubmit={submit} className="space-y-4">
                            {/* ユーザー名 */}
                            <div>
                                <InputLabel
                                    htmlFor="name"
                                    value={
                                        <>
                                            ユーザー名{" "}
                                            <span className="text-red-600">
                                                *
                                            </span>
                                        </>
                                    }
                                />
                                <TextInput
                                    id="name"
                                    name="name"
                                    value={data.name}
                                    placeholder="ユーザー名"
                                    className="mt-1 block w-full"
                                    autoComplete="name"
                                    isFocused={true}
                                    onChange={(e) =>
                                        setData("name", e.target.value)
                                    }
                                />
                                <InputError
                                    message={errors.name}
                                    className="mt-2"
                                />
                            </div>

                            {/* メールアドレス */}
                            <div>
                                <InputLabel
                                    htmlFor="email"
                                    value={
                                        <>
                                            メールアドレス{" "}
                                            <span className="text-red-600">
                                                *
                                            </span>
                                        </>
                                    }
                                />
                                <TextInput
                                    id="email"
                                    type="email"
                                    name="email"
                                    value={data.email}
                                    placeholder="メールアドレス"
                                    className="mt-1 block w-full"
                                    autoComplete="username"
                                    onChange={(e) =>
                                        setData("email", e.target.value)
                                    }
                                />
                                <InputError
                                    message={errors.email}
                                    className="mt-2"
                                />
                            </div>

                            {/* パスワード */}
                            <div>
                                <InputLabel
                                    htmlFor="password"
                                    value={
                                        <>
                                            パスワード{" "}
                                            <span className="text-red-600">
                                                *
                                            </span>
                                        </>
                                    }
                                />
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    value={data.password}
                                    placeholder="パスワード（8文字以上）"
                                    className="mt-1"
                                    autoComplete="new-password"
                                    minLength={8}
                                    onChange={(e) =>
                                        setData("password", e.target.value)
                                    }
                                />
                                <InputError
                                    message={errors.password}
                                    className="mt-2"
                                />
                            </div>

                            {/* パスワード確認 */}
                            <div>
                                <InputLabel
                                    htmlFor="password_confirmation"
                                    value={
                                        <>
                                            パスワード（確認用）{" "}
                                            <span className="text-red-600">
                                                *
                                            </span>
                                        </>
                                    }
                                />
                                <PasswordInput
                                    id="password_confirmation"
                                    label="パスワード（確認用）"
                                    name="password_confirmation"
                                    value={data.password_confirmation}
                                    placeholder="パスワード確認（8文字以上）"
                                    className="mt-1"
                                    autoComplete="new-password"
                                    minLength={8}
                                    onChange={(e) =>
                                        setData(
                                            "password_confirmation",
                                            e.target.value
                                        )
                                    }
                                />
                                <InputError
                                    message={errors.password_confirmation}
                                    className="mt-2"
                                />
                            </div>

                            {/* 規約への同意 */}
                            <div>
                                <label className="flex items-start gap-2 text-sm text-gray-700">
                                    <Checkbox
                                        name="terms"
                                        className="mt-0.5"
                                        required
                                        checked={data.terms}
                                        onChange={(e) =>
                                            setData("terms", e.target.checked)
                                        }
                                    />
                                    <span>
                                        <TermsLinks />
                                        に同意する
                                    </span>
                                </label>
                                <InputError
                                    message={errors.terms}
                                    className="mt-2"
                                />
                            </div>

                            {/* 登録ボタン */}
                            <PrimaryButton
                                className="w-full justify-center py-3 !text-base !tracking-normal bg-green-500 enabled:hover:bg-green-600 text-white"
                                disabled={!canSubmit || processing}
                            >
                                登録する
                            </PrimaryButton>

                            <p className="text-center text-sm">
                                <Link
                                    href={route("login")}
                                    className="text-gray-600 underline hover:text-gray-900"
                                >
                                    すでに登録済みの方はこちら
                                </Link>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
