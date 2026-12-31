import InputError from "@/Components/InputError";
import InputLabel from "@/Components/InputLabel";
import PrimaryButton from "@/Components/PrimaryButton";
import TextInput from "@/Components/TextInput";
import AppLayout from "@/Layouts/AppLayout";
import { Head, useForm, router, Link } from "@inertiajs/react";
import { useEffect, useState } from "react";

const WAIT_SECONDS = 60; // 続けて送れるまでの時間（config/auth.php の throttle と同じ）

export default function ForgotPassword({ status }) {
    const { data, setData, post, processing, errors, setError, clearErrors } = useForm({
        email: "",
    });

    // メールアドレスを入れるまで、送れないようにする
    const email = data.email.trim().toLowerCase();

    // 送ったあとしばらくは、同じメールアドレスに送れないようにする
    // （登録がなくても同じ動きにして、登録があるかを分からないようにする）
    const [sentAt, setSentAt] = useState({}); // メールアドレスごとの、送った時刻
    const [now, setNow] = useState(Date.now());
    const wait = sentAt[email]
        ? Math.ceil(WAIT_SECONDS - (now - sentAt[email]) / 1000)
        : 0;
    const waiting = wait > 0;
    useEffect(() => {
        if (!waiting) return;
        const timer = setInterval(() => setNow(Date.now()), 1000);
        return () => clearInterval(timer);
    }, [waiting]);

    const canSubmit = email !== "" && !waiting;

    const submit = (e) => {
        e.preventDefault();
        clearErrors();
        // 通信できなかったとき（送れたと思って、待たせないため）
        const stopListening = router.on("exception", (event) => {
            event.preventDefault();
            setError(
                "email",
                "送れませんでした。接続を確かめて、もう一度お試しください。"
            );
        });
        post(route("password.email"), {
            onSuccess: () => {
                const time = Date.now();
                setNow(time);
                setSentAt((prev) => ({ ...prev, [email]: time }));
            },
            onFinish: stopListening,
        });
    };

    return (
        <AppLayout>
            <Head title="パスワードをお忘れですか?" />

            <div className="auth-screen flex min-h-screen items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
                <div className="w-full max-w-2xl">
                    <div className="bg-white shadow-xl rounded-2xl px-6 py-10 sm:p-12">
                        <h1 className="text-xl sm:text-2xl font-bold text-center text-gray-900 mb-6">
                            パスワードをお忘れですか？
                        </h1>

                        <p className="mb-8 text-gray-700 text-center leading-relaxed">
                            ご登録のメールアドレスを入力すると、再設定のリンクをメールでお送りします。
                            そのリンクから新しいパスワードを設定できます。
                        </p>

                        {/* 送ったあとの案内（あとで読み返せるように、消えない形で出す） */}
                        {status && !errors.email && !processing && (
                            <p
                                role="status"
                                className="mb-6 text-sm leading-relaxed text-green-700"
                            >
                                {status}
                            </p>
                        )}

                        <form onSubmit={submit} className="space-y-6">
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
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                                    isFocused
                                    autoComplete="username"
                                    placeholder="メールアドレスを入力"
                                    onChange={(e) =>
                                        setData("email", e.target.value)
                                    }
                                />
                                <InputError
                                    message={errors.email}
                                    className="mt-2 text-sm text-red-600"
                                />
                            </div>

                            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                                {/* ホームに戻るボタン */}
                                <Link
                                    href={route("home")}
                                    className="w-full sm:w-auto border border-gray-400 bg-white hover:bg-gray-100 text-gray-700 font-semibold px-6 py-3 rounded-xl shadow text-center transition-colors duration-200"
                                >
                                    ホーム画面に戻る
                                </Link>

                                {/* パスワードリセット送信ボタン */}
                                <PrimaryButton
                                    disabled={!canSubmit || processing}
                                    className="w-full sm:w-auto justify-center !text-base !tracking-normal bg-blue-600 enabled:hover:bg-blue-700 text-white font-semibold px-6 py-3 rounded-xl shadow transition-colors duration-200"
                                >
                                    {waiting
                                        ? `あと${wait}秒で、もう一度送れます`
                                        : "再設定のリンクを送る"}
                                </PrimaryButton>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
