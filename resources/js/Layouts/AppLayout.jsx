import Header from "../Shared/Header";
import Footer from "../Shared/Footer";

export default function AppLayout({ children }) {
    return (
        // 背景の色は、ここで全画面まとめて決める
        <div className="flex flex-col min-h-screen relative bg-purple-50">
            {/* ヘッダー */}
            <Header />

            {/* ページコンテンツ */}
            <main className="flex-1">{children}</main>

            {/* フッター（広い画面だけ下に固定。スマホで固定すると、中身が隠れて押せなくなる） */}
            <Footer className="lg:sticky lg:bottom-0 w-full lg:z-50" />
        </div>
    );
}
