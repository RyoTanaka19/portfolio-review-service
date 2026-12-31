import React, { useState } from "react";
import ImageInput from "@/Components/ImageInput";
import InputError from "@/Components/InputError";
import InputLabel from "@/Components/InputLabel";
import PrimaryButton from "@/Components/PrimaryButton";
import TextInput from "@/Components/TextInput";
import { Link, useForm, usePage } from "@inertiajs/react";
import FlashMessage from "@/Components/FlashMessage/FlashMessage";
import axios from "axios";

export default function UpdateProfileInformation({
    mustVerifyEmail,
    status,
    className = "",
}) {
    const { user, allTags = [], userProfileImageUrl } = usePage().props;

    const { data, setData, errors } = useForm({
        _method: "patch",
        name: user.name,
        email: user.email,
        tags: user.tags?.map((tag) => tag.id) || [],
        profile_image: null,
        git_url: user.git_url || "",
    });

    const [savedImageUrl, setSavedImageUrl] = useState(
        userProfileImageUrl || null
    );
    const [imageRemoved, setImageRemoved] = useState(false); // 保存してある画像を外したか
    const [saving, setSaving] = useState(false);

    // エラーの文を出し、最初に直す欄を選んだ状態にする
    const showErrors = (newErrors) => {
        setLocalErrors(newErrors);
        const first = ["name", "email", "git_url", "profile_image"].find(
            (field) => newErrors[field]
        );
        if (first) document.getElementById(first)?.focus();
    };
    const [flashMessage, setFlashMessage] = useState(null); // { message: "", type: "success" | "error" }
    const [localErrors, setLocalErrors] = useState({});

    const toggleTag = (tagId) => {
        if (data.tags.includes(tagId)) {
            setData(
                "tags",
                data.tags.filter((id) => id !== tagId)
            );
        } else {
            setData("tags", [...data.tags, tagId]);
        }
    };

    const submit = async (e) => {
        e.preventDefault();

        const validationErrors = {};
        if (!data.name.trim()) validationErrors.name = "名前を入力してください";
        if (!data.email.trim())
            validationErrors.email = "メールアドレスを入力してください";
        showErrors(validationErrors);
        if (Object.keys(validationErrors).length > 0) {
            setFlashMessage({
                message: "入力内容にエラーがあります",
                type: "error",
            });
            return;
        }

        setSaving(true);
        try {
            const formData = new FormData();
            formData.append("_method", "patch");
            formData.append("name", data.name);
            formData.append("email", data.email);
            data.tags.forEach((id) => formData.append("tags[]", id));
            formData.append("git_url", data.git_url);
            if (data.profile_image)
                formData.append("profile_image", data.profile_image);
            else if (imageRemoved) formData.append("delete_profile_image", "1");

            const response = await axios.post(
                route("profile.update"),
                formData
            );

            if (response.data.success) {
                const updatedUser = response.data.user;

                setSavedImageUrl(response.data.profileImageUrl);
                setImageRemoved(false);

                setData({
                    _method: "patch",
                    name: updatedUser.name,
                    email: updatedUser.email,
                    tags: updatedUser.tags.map((tag) => tag.id),
                    profile_image: null,
                    git_url: updatedUser.git_url || "",
                });

                window.dispatchEvent(
                    new CustomEvent("user-updated", { detail: updatedUser })
                );

                setFlashMessage({
                    message:
                        response.data.message ||
                        "プロフィール情報を更新しました",
                    type: "success",
                });
            } else {
                setFlashMessage({
                    message: response.data.message || "更新に失敗しました",
                    type: "error",
                });
            }
        } catch (error) {
            console.error(error);
            if (error.response && error.response.status === 422) {
                const serverErrors = error.response.data.errors || {};
                showErrors(serverErrors);
                setFlashMessage({
                    message: "入力内容にエラーがあります",
                    type: "error",
                });
            } else {
                setFlashMessage({
                    message:
                        error.response?.data?.message ||
                        "サーバーエラーが発生しました",
                    type: "error",
                });
            }
        } finally {
            setSaving(false);
        }
    };

    return (
        <section className={className}>
            {flashMessage && (
                <FlashMessage
                    message={flashMessage.message}
                    type={flashMessage.type}
                    onClose={() => setFlashMessage(null)}
                />
            )}

            <header>
                <h2 className="text-lg font-medium text-gray-900">
                    プロフィール情報
                </h2>
                <p className="mt-1 text-sm text-gray-600">
                    アカウントのプロフィール情報、メールアドレス、タグを更新できます。
                </p>
            </header>

            <form
                onSubmit={submit}
                encType="multipart/form-data"
                className="mt-6 space-y-6"
            >
                {/* 名前 */}
                <div>
                    <InputLabel htmlFor="name" value="名前" required />
                    <TextInput
                        id="name"
                        aria-invalid={Boolean(localErrors.name)}
                        className="mt-1 block w-full"
                        value={data.name}
                        onChange={(e) => setData("name", e.target.value)}
                        autoComplete="name"
                    />
                    <InputError
                        className="mt-2"
                        message={localErrors.name || errors.name}
                    />
                </div>

                {/* メール */}
                <div>
                    <InputLabel htmlFor="email" value="メールアドレス" required />
                    <TextInput
                        id="email"
                        aria-invalid={Boolean(localErrors.email)}
                        type="email"
                        className="mt-1 block w-full"
                        value={data.email}
                        onChange={(e) => setData("email", e.target.value)}
                        autoComplete="username"
                    />
                    <InputError
                        className="mt-2"
                        message={localErrors.email || errors.email}
                    />
                </div>

                {/* GitHub URL */}
                <div>
                    <InputLabel htmlFor="git_url" value="GitHub URL" />
                    <TextInput
                        id="git_url"
                        aria-invalid={Boolean(localErrors.git_url)}
                        type="url"
                        className="mt-1 block w-full"
                        value={data.git_url}
                        onChange={(e) => setData("git_url", e.target.value)}
                        placeholder="https://github.com/username"
                    />
                    <InputError
                        className="mt-2"
                        message={localErrors.git_url || errors.git_url}
                    />
                </div>

                {/* プロフィール画像 */}
                <div>
                    <ImageInput
                        id="profile_image"
                        label="プロフィール画像"
                        labelClassName="mb-1 text-sm font-medium text-gray-700"
                        file={data.profile_image}
                        savedUrl={imageRemoved ? null : savedImageUrl}
                        onChange={(file) => {
                            setData("profile_image", file);
                            setImageRemoved(true);
                        }}
                        error={localErrors.profile_image}
                        round
                    />
                </div>

                {/* タグ選択 */}
                <div>
                    <p className="text-sm font-medium text-gray-700">
                        使っている技術のタグ
                    </p>
                    <div className="mt-2 flex flex-wrap gap-2">
                        {allTags.map((tag) => (
                            <button
                                key={tag.id}
                                type="button"
                                onClick={() => toggleTag(tag.id)}
                                aria-pressed={data.tags.includes(tag.id)}
                                className={`px-3 py-1 rounded-full border ${
                                    data.tags.includes(tag.id)
                                        ? "bg-green-700 text-white border-green-700"
                                        : "bg-white text-gray-700 border-gray-300"
                                } text-sm`}
                            >
                                {tag.name}
                            </button>
                        ))}
                    </div>
                    <InputError className="mt-2" message={errors.tags} />
                </div>

                {/* 保存 */}
                <div className="flex items-center gap-4">
                    <PrimaryButton
                        disabled={saving}
                        className="bg-blue-600 hover:bg-blue-700 text-white"
                    >
                        {saving ? "保存中…" : "保存"}
                    </PrimaryButton>
                    <Link
                        href={route("profile.show", user.id)}
                        className="rounded-md border border-gray-400 bg-white px-4 py-2 text-xs font-semibold tracking-widest text-gray-700 hover:bg-gray-100"
                    >
                        マイページに戻る
                    </Link>
                </div>
            </form>
        </section>
    );
}
