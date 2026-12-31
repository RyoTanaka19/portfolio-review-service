import { Head } from "@inertiajs/react";
import AppLayout from "@/Layouts/AppLayout";

// 利用規約・プライバシーポリシーの共通の形
export function LegalPage({ title, dates, children }) {
    return (
        <AppLayout>
            <Head title={title} />
            <div className="max-w-screen-lg mx-auto px-4">
                <div className="bg-white rounded-2xl shadow-lg p-6 md:p-12 my-10 leading-relaxed">
                    <h1 className="text-3xl md:text-4xl font-bold text-center mb-12">
                        {title}
                    </h1>
                    <div className="space-y-10">{children}</div>
                    <div className="mt-12 text-right text-sm text-gray-500">
                        {dates.map((date) => (
                            <p key={date}>{date}</p>
                        ))}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}

export function LegalSection({ title, children }) {
    return (
        <section className="space-y-3">
            <h2 className="text-lg md:text-xl font-semibold mb-4 border-l-4 border-purple-500 pl-3 py-1 bg-purple-50 rounded">
                {title}
            </h2>
            {children}
        </section>
    );
}

export function LegalList({ items }) {
    return (
        <ul className="list-disc pl-6 space-y-1">
            {items.map((item) => (
                <li key={item}>{item}</li>
            ))}
        </ul>
    );
}
