import { useState } from "react";
import { Head, useForm } from "@inertiajs/react";
import AppLayout from "@/Layouts/AppLayout";
import FlashMessage from "@/Components/FlashMessage/FlashMessage";
import InputError from "@/Components/InputError";
import InputLabel from "@/Components/InputLabel";
import PrimaryButton from "@/Components/PrimaryButton";
import TextInput from "@/Components/TextInput";

// サーバーの上限（ContactRequest）と合わせる
const MAX_LENGTH = 1000;

function RequiredLabel({ htmlFor, children }) {
    return (
        <InputLabel htmlFor={htmlFor}>
            {children} <span className="text-red-600">*</span>
        </InputLabel>
    );
}

export default function ContactForm({ name, email }) {
    const { data, setData, post, processing, errors } = useForm({
        name,
        email,
        message: "",
    });
    const [flashMessage, setFlashMessage] = useState("");

    // 必須の項目がすべて入力されるまで、送信ボタンを押せないようにする
    const canSubmit =
        data.name.trim() !== "" &&
        data.email.trim() !== "" &&
        data.message.trim() !== "";

    const submit = (e) => {
        e.preventDefault();
        setFlashMessage(""); // 前の「送信しました」を消してから送る
        // 送れなかったときは、書いた文章を残したまま知らせる
        post(route("contact.store"), {
            preserveScroll: true,
            onSuccess: () => {
                setData("message", ""); // reset だと、2回目から前に送った文に戻る
                setFlashMessage("お問い合わせを送信しました");
            },
        });
    };

    return (
        <AppLayout>
            <Head title="お問い合わせ" />
            <FlashMessage
                message={flashMessage}
                onClose={() => setFlashMessage("")}
            />

            <div className="auth-screen flex min-h-screen items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
                <div className="auth-card w-full max-w-md lg:max-w-xl bg-white shadow-md rounded-lg px-8 py-10 lg:px-12">
                    <h1 className="text-2xl font-bold text-center text-blue-600 mb-6">
                        お問い合わせ
                    </h1>

                    <form onSubmit={submit}>
                        {/* 送信中は、書き直しや2回目の送信ができないようにする */}
                        <fieldset disabled={processing} className="space-y-4">
                            {errors.form && (
                                <p
                                    role="alert"
                                    className="whitespace-pre-line text-sm text-red-600"
                                >
                                    {errors.form}
                                </p>
                            )}

                            <div>
                                <RequiredLabel htmlFor="name">
                                    お名前
                                </RequiredLabel>
                                <TextInput
                                    id="name"
                                    name="name"
                                    value={data.name}
                                    className="mt-1 block w-full"
                                    autoComplete="name"
                                    maxLength={50}
                                    onChange={(e) =>
                                        setData("name", e.target.value)
                                    }
                                />
                                <InputError
                                    message={errors.name}
                                    className="mt-1"
                                />
                            </div>

                            <div>
                                <RequiredLabel htmlFor="email">
                                    メールアドレス
                                </RequiredLabel>
                                <TextInput
                                    id="email"
                                    type="email"
                                    name="email"
                                    value={data.email}
                                    className="mt-1 block w-full"
                                    autoComplete="email"
                                    maxLength={255}
                                    onChange={(e) =>
                                        setData("email", e.target.value)
                                    }
                                />
                                <InputError
                                    message={errors.email}
                                    className="mt-1"
                                />
                            </div>

                            <div>
                                <RequiredLabel htmlFor="message">
                                    お問い合わせ内容
                                </RequiredLabel>
                                <textarea
                                    id="message"
                                    name="message"
                                    rows={6}
                                    maxLength={MAX_LENGTH}
                                    value={data.message}
                                    onChange={(e) =>
                                        setData("message", e.target.value)
                                    }
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                />
                                <p className="mt-1 text-right text-xs text-gray-500">
                                    {data.message.length} / {MAX_LENGTH}文字
                                </p>
                                <InputError message={errors.message} />
                            </div>

                            <PrimaryButton
                                className="w-full justify-center py-3 !text-base !tracking-normal bg-blue-600 enabled:hover:bg-blue-700 text-white"
                                disabled={!canSubmit || processing}
                            >
                                {processing ? "送信中..." : "送信する"}
                            </PrimaryButton>
                        </fieldset>
                    </form>
                </div>
            </div>
        </AppLayout>
    );
}
