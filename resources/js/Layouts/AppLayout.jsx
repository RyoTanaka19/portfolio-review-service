import Header from "../Shared/Header";
import Footer from "../Shared/Footer";

export default function AppLayout({ children }) {
    return (
        <div className="flex flex-col min-h-screen relative">
            {/* ヘッダー */}
            <Header />

            {/* ページコンテンツ */}
            <main className="flex-1 lg:pb-24">{children}</main>
            {/* ↑ lg:pb-24で、固定したフッター分の余白を確保 */}

            {/* フッター（広い画面だけ下に固定。スマホで固定すると、中身が隠れて押せなくなる） */}
            <Footer className="lg:fixed lg:bottom-0 lg:left-0 w-full lg:z-50" />
        </div>
    );
}
