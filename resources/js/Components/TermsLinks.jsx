// 入力の途中で読んでも内容が消えないよう、別のタブで開く
export default function TermsLinks() {
    return (
        <>
            <a
                href="/terms"
                target="_blank"
                rel="noreferrer"
                className="text-blue-600 underline hover:text-blue-800"
            >
                利用規約
            </a>
            と
            <a
                href="/privacy"
                target="_blank"
                rel="noreferrer"
                className="text-blue-600 underline hover:text-blue-800"
            >
                プライバシーポリシー
            </a>
        </>
    );
}
