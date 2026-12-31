import React, { useRef, useState } from "react";
import { router } from "@inertiajs/react";
import ImageInput from "@/Components/ImageInput";
import LeaveGuard from "@/Components/LeaveGuard";
import TagsInput from "@/Components/Tag/TagsInput";

// 画面の上から順に並べた欄（エラーのとき、最初の欄を探すのに使う）
const FIELDS = [
    "title",
    "description",
    "service_url",
    "repository_url",
    "image",
    "tags",
];
const fieldId = (name) => `portfolio-${name}`;

// 欄の名前・入力欄・エラーの文をまとめて出す
function Field({ name, label, required = false, error, children }) {
    return (
        <div className="mb-6">
            <label
                htmlFor={fieldId(name)}
                className="block font-semibold text-lg mb-2"
            >
                {label}
                {required && <span className="text-red-500"> *</span>}
            </label>
            {children}
            {error && (
                <p
                    id={`${fieldId(name)}-error`}
                    className="text-red-600 mt-2 text-sm"
                >
                    {error}
                </p>
            )}
        </div>
    );
}

// 入力欄に共通する設定（エラーのときは枠を赤くし、エラーの文と結びつける）
const inputProps = (name, error) => ({
    id: fieldId(name),
    "aria-invalid": Boolean(error),
    "aria-describedby": error ? `${fieldId(name)}-error` : undefined,
    className: `w-full border-2 px-4 py-3 rounded-lg shadow-sm ${
        error
            ? "border-red-500 focus:border-red-500 focus:ring-red-500"
            : "border-gray-300"
    }`,
});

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
    const sendingRef = useRef(false);

    // 最初の内容から変わったか（変わっていれば、離れる前に確かめる）
    const snapshot = JSON.stringify([
        title,
        description,
        serviceUrl,
        serviceClosed,
        repositoryUrl,
        tags.map((tag) => tag.name),
        savedImageUrl,
        Boolean(image),
    ]);
    const firstSnapshot = useRef(snapshot);
    const dirty = snapshot !== firstSnapshot.current;

    // 必須の欄がすべて入るまで、送信のボタンを押せない
    const filled =
        title.trim() !== "" &&
        description.trim() !== "" &&
        serviceUrl.trim() !== "" &&
        tags.length > 0;

    // エラーの文を出し、最初にエラーが出た欄まで画面を動かす
    const showErrors = (newErrors) => {
        setErrors(newErrors);
        const first = FIELDS.find((name) => newErrors[name]);
        const element = first && document.getElementById(fieldId(first));
        element?.scrollIntoView({ block: "center" });
        element?.focus({ preventScroll: true });
    };

    const handleSubmit = (e) => {
        e.preventDefault();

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

        sendingRef.current = true;
        setErrors({});
        // 通信できなかったとき（何も出ないと、投稿できたか分からないため）
        const stopListening = router.on("exception", (event) => {
            event.preventDefault();
            setErrors({
                form: "通信できませんでした。接続を確かめて、もう一度お試しください。",
            });
        });
        router.post(onSubmitRoute, formData, {
            onStart: () => setSending(true),
            onFinish: () => {
                stopListening();
                sendingRef.current = false;
                setSending(false);
            },
            onError: showErrors,
            preserveScroll: true,
            preserveState: true,
        });
    };

    return (
        <form
            onSubmit={handleSubmit}
            className="bg-white p-8 rounded-lg shadow-lg w-full max-w-3xl mx-auto"
        >
            <Field
                name="title"
                label="作品タイトル"
                required
                error={errors.title}
            >
                <input
                    type="text"
                    value={title}
                    onChange={(e) => setTitle(e.target.value)}
                    placeholder="例：読書メモ"
                    {...inputProps("title", errors.title)}
                />
            </Field>
            <Field
                name="description"
                label="作品説明"
                required
                error={errors.description}
            >
                <textarea
                    value={description}
                    onChange={(e) => setDescription(e.target.value)}
                    placeholder="例：読んだ本の感想を記録して、あとから探せるサービスです。"
                    rows={5}
                    {...inputProps("description", errors.description)}
                />
            </Field>
            <Field
                name="service_url"
                label="サービスURL"
                required
                error={errors.service_url}
            >
                <input
                    type="url"
                    value={serviceUrl}
                    onChange={(e) => setServiceUrl(e.target.value)}
                    placeholder="https://example.com"
                    {...inputProps("service_url", errors.service_url)}
                />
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
            </Field>
            <Field
                name="repository_url"
                label="このサービスのリポジトリURL（任意）"
                error={errors.repository_url}
            >
                <input
                    type="url"
                    value={repositoryUrl}
                    onChange={(e) => setRepositoryUrl(e.target.value)}
                    placeholder="https://github.com/user/app"
                    {...inputProps("repository_url", errors.repository_url)}
                />
            </Field>
            {/* 画像 */}
            <div className="mb-6">
                <ImageInput
                    id={fieldId("image")}
                    label="作品の画像（任意）"
                    file={image}
                    savedUrl={savedImageUrl}
                    onChange={(file) => {
                        setImage(file);
                        setSavedImageUrl(null);
                        setErrors((prev) => ({ ...prev, image: undefined }));
                    }}
                    error={errors.image}
                >
                    <p className="mt-2 text-sm leading-relaxed text-gray-600">
                        選ばなくても投稿できます。
                        <br />
                        その場合は、作品のサイトに設定されている画像（SNSにURLを貼ったときに出る画像）を自動で表示します。
                    </p>
                </ImageInput>
            </div>
            <Field name="tags" label="タグ" required error={errors.tags}>
                <TagsInput
                    value={tags}
                    onChange={(selected) => {
                        setTags(selected);
                        if (selected.length > 0) {
                            setErrors((prev) => ({ ...prev, tags: undefined }));
                        }
                    }}
                    inputProps={inputProps("tags", errors.tags)}
                />
            </Field>
            {errors.form && (
                <p
                    role="alert"
                    className="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700"
                >
                    {errors.form}
                </p>
            )}
            <button
                type="submit"
                disabled={sending || !filled}
                className="disabled:cursor-not-allowed disabled:opacity-50 disabled:hover:bg-blue-600 w-full px-6 py-3 bg-blue-600 text-white rounded-lg shadow-md hover:bg-blue-700 focus:outline-none"
            >
                {sending ? `${buttonText}中…` : buttonText}
            </button>
            <LeaveGuard dirty={dirty} sendingRef={sendingRef} />
        </form>
    );
}
