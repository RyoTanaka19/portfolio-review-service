import React, { useState } from "react";
import { router } from "@inertiajs/react";
import ImageInput from "@/Components/ImageInput";
import TagsInput from "@/Components/Tag/TagsInput";

export default function PortfolioForm({
    initialData = {}, // title, description, service_url, tags
    onSubmitRoute,
    method = "post",
    buttonText = "投稿",
}) {
    const [title, setTitle] = useState(initialData.title || "");
    const [description, setDescription] = useState(
        initialData.description || ""
    );
    const [serviceUrl, setServiceUrl] = useState(initialData.service_url || "");
    const [serviceClosed, setServiceClosed] = useState(
        Boolean(initialData.service_closed)
    );
    const isEdit = method.toLowerCase() === "put";
    const [repositoryUrl, setRepositoryUrl] = useState(
        initialData.repository_url || ""
    );
    const [tags, setTags] = useState(
        (initialData.tags || []).map((name) => ({ name }))
    );
    const [image, setImage] = useState(null); // 新しく選んだ画像
    const [savedImageUrl, setSavedImageUrl] = useState(
        initialData.uploaded_image_url || null
    );
    const [errors, setErrors] = useState({});
    const [sending, setSending] = useState(false);

    const handleSubmit = (e) => {
        e.preventDefault();

        // クライアント側バリデーション
        const newErrors = {};
        if (!title.trim()) newErrors.title = "作品タイトルは必須です";
        if (!description.trim()) newErrors.description = "作品説明は必須です";
        if (!serviceUrl.trim()) newErrors.service_url = "サービスURLは必須です";
        if (tags.length === 0) newErrors.tags = "タグは必須です";

        if (Object.keys(newErrors).length > 0) {
            setErrors(newErrors);
            return;
        }

        // FormData 作成
        const formData = new FormData();
        if (isEdit) {
            formData.append("_method", "put");
            formData.append("service_closed", serviceClosed ? "1" : "0");
            // 前に入れた画像を「×」で外したとき
            if (initialData.uploaded_image_url && !savedImageUrl) {
                formData.append("remove_image", "1");
            }
        }
        formData.append("title", title);
        formData.append("description", description);
        formData.append("service_url", serviceUrl);
        formData.append("repository_url", repositoryUrl);
        if (image) formData.append("image", image);
        tags.forEach((t, idx) => formData.append(`tags[${idx}]`, t.name));

        router.post(onSubmitRoute, formData, {
            onStart: () => setSending(true),
            onFinish: () => setSending(false),
            onError: (err) => setErrors(err),
            preserveScroll: true,
            preserveState: true,
        });
    };

    return (
        <form
            onSubmit={handleSubmit}
            className="bg-white p-8 rounded-lg shadow-lg w-full max-w-3xl mx-auto"
        >
            {/* タイトル */}
            <div className="mb-6">
                <label className="block font-semibold text-lg mb-2">
                    作品タイトル <span className="text-red-500">*</span>
                </label>
                <input
                    type="text"
                    value={title}
                    onChange={(e) => setTitle(e.target.value)}
                    placeholder="作品のタイトル名"
                    className={`w-full border-2 px-4 py-3 rounded-lg shadow-sm ${
                        errors.title ? "border-red-500" : "border-gray-300"
                    }`}
                />
                {errors.title && (
                    <p className="text-red-500 mt-2 text-sm">{errors.title}</p>
                )}
            </div>
            {/* 説明 */}
            <div className="mb-6">
                <label className="block font-semibold text-lg mb-2">
                    作品説明 <span className="text-red-500">*</span>
                </label>
                <textarea
                    value={description}
                    onChange={(e) => setDescription(e.target.value)}
                    placeholder="このサービスの具体的な説明"
                    className={`w-full border-2 px-4 py-3 rounded-lg shadow-sm ${
                        errors.description
                            ? "border-red-500"
                            : "border-gray-300"
                    }`}
                    rows={5}
                />
                {errors.description && (
                    <p className="text-red-500 mt-2 text-sm">
                        {errors.description}
                    </p>
                )}
            </div>
            {/* サービスURL */}
            <div className="mb-6">
                <label className="block font-semibold text-lg mb-2">
                    サービスURL <span className="text-red-500">*</span>
                </label>
                <input
                    type="url"
                    value={serviceUrl}
                    onChange={(e) => setServiceUrl(e.target.value)}
                    placeholder="デプロイしているサービスのURL"
                    className={`w-full border-2 px-4 py-3 rounded-lg shadow-sm ${
                        errors.service_url
                            ? "border-red-500"
                            : "border-gray-300"
                    }`}
                />
                {errors.service_url && (
                    <p className="text-red-500 mt-2 text-sm">
                        {errors.service_url}
                    </p>
                )}
                {isEdit && (
                    <label className="mt-3 flex items-center gap-2 text-gray-700">
                        <input
                            type="checkbox"
                            checked={serviceClosed}
                            onChange={(e) => setServiceClosed(e.target.checked)}
                            className="rounded border-gray-400 text-blue-600 focus:ring-blue-500"
                        />
                        このサービスの公開は終了しました
                    </label>
                )}
            </div>
            {/* GitHub URL */}
            <div className="mb-6">
                <label className="block font-semibold text-lg mb-2">
                    このサービスのリポジトリURL（任意）
                </label>
                <input
                    type="url"
                    value={repositoryUrl}
                    onChange={(e) => setRepositoryUrl(e.target.value)}
                    placeholder="このサービスのリポジトリURL"
                    className="w-full border-2 px-4 py-3 rounded-lg shadow-sm border-gray-300"
                />
            </div>
            {/* 画像 */}
            <div className="mb-6">
                <ImageInput
                    label="作品の画像（任意）"
                    file={image}
                    savedUrl={savedImageUrl}
                    onChange={(file) => {
                        setImage(file);
                        setSavedImageUrl(null);
                        setErrors((prev) => ({ ...prev, image: undefined }));
                    }}
                    error={errors.image}
                />
            </div>
            {/* タグ */}{" "}
            <div className="mb-6">
                {" "}
                <label className="block font-semibold text-lg mb-2">
                    {" "}
                    タグ <span className="text-red-500">*</span>{" "}
                </label>{" "}
                <TagsInput value={tags} onChange={setTags} />{" "}
                {errors.tags && (
                    <p className="text-red-500 mt-2 text-sm">{errors.tags}</p>
                )}{" "}
            </div>
            <button
                type="submit"
                disabled={sending}
                className="disabled:opacity-50 w-full px-6 py-3 bg-blue-500 text-white rounded-lg shadow-md hover:bg-blue-600 focus:outline-none"
            >
                {buttonText}
            </button>
        </form>
    );
}
