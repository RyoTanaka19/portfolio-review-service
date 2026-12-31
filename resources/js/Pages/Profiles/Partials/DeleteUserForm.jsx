import DangerButton from "@/Components/DangerButton";
import InputError from "@/Components/InputError";
import InputLabel from "@/Components/InputLabel";
import Modal from "@/Components/Modal";
import SecondaryButton from "@/Components/SecondaryButton";
import TextInput from "@/Components/TextInput";
import { useForm } from "@inertiajs/react";
import { useRef, useState } from "react";

export default function DeleteUserForm({ usesGoogle, className = "" }) {
    const [confirmingUserDeletion, setConfirmingUserDeletion] = useState(false);
    const input = useRef();
    // Googleの利用者には、パスワードの代わりに「退会する」と入力してもらう
    const field = usesGoogle ? "confirmation" : "password";
    const label = usesGoogle ? "退会する" : "パスワード";

    const {
        data,
        setData,
        delete: destroy,
        processing,
        reset,
        errors,
        clearErrors,
    } = useForm({
        [field]: "",
    });

    const confirmUserDeletion = () => {
        setConfirmingUserDeletion(true);
    };

    const closeModal = () => {
        setConfirmingUserDeletion(false);
        clearErrors();
        reset();
    };

    // サーバー側エラーメッセージを日本語に変換
    const translateError = (field, message) => {
        if (!message) return "";
        if (field === "password") {
            if (
                message.includes("The password is incorrect") ||
                message.includes("正しくありません")
            ) {
                return "正しいパスワードでありません";
            }
            return "パスワードは必須です。";
        }
        return message;
    };

    const deleteUser = (e) => {
        e.preventDefault();

        destroy(route("profile.destroy"), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
            onError: () => input.current.focus(),
            onFinish: () => reset(),
        });
    };

    return (
        <section className={`space-y-6 ${className}`}>
            <header>
                <h2 className="text-lg font-medium text-gray-900">
                    アカウント削除
                </h2>

                <p className="mt-1 text-sm text-gray-600">
                    アカウントを削除すると、関連するすべてのデータやリソースが完全に削除されます。削除する前に、必要なデータや情報は必ずダウンロードしてください。
                </p>
            </header>

            <DangerButton onClick={confirmUserDeletion}>
                アカウント削除
            </DangerButton>

            <Modal show={confirmingUserDeletion} onClose={closeModal}>
                <form onSubmit={deleteUser} className="p-6">
                    <h2 className="text-lg font-medium text-gray-900">
                        本当にアカウントを削除してもよろしいですか？
                    </h2>

                    <p className="mt-1 text-sm text-gray-600">
                        アカウントを削除すると、関連するすべてのデータやリソースが完全に削除されます。
                        {usesGoogle
                            ? "「退会する」と入力して、アカウント削除を確定してください。"
                            : "パスワードを入力して、アカウント削除を確定してください。"}
                    </p>

                    <div className="mt-6">
                        <InputLabel
                            htmlFor={`delete-${field}`}
                            value={label}
                            className="sr-only"
                        />

                        <TextInput
                            id={`delete-${field}`}
                            type={usesGoogle ? "text" : "password"}
                            name={field}
                            ref={input}
                            value={data[field]}
                            onChange={(e) =>
                                setData(field, e.target.value)
                            }
                            className="mt-1 block w-3/4"
                            isFocused
                            placeholder={label}
                        />

                        <InputError
                            message={translateError(
                                field,
                                errors[field]
                            )}
                            className="mt-2"
                        />
                    </div>

                    <div className="mt-6 flex justify-end">
                        <SecondaryButton onClick={closeModal}>
                            キャンセル
                        </SecondaryButton>

                        <DangerButton className="ms-3" disabled={processing}>
                            アカウント削除
                        </DangerButton>
                    </div>
                </form>
            </Modal>
        </section>
    );
}
