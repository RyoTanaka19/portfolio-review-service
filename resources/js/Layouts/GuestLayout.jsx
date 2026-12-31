import { Link } from "@inertiajs/react";

export default function GuestLayout({ children }) {
    return (
        <div className="flex min-h-screen flex-col items-center bg-purple-50 pt-6 sm:justify-center sm:pt-0">
            <div>
                <Link href="/">
                    <h1 className="text-3xl font-bold text-gray-700">
                        PortfolioReview
                    </h1>
                </Link>
            </div>

            <div className="mt-6 w-full overflow-hidden bg-white px-6 py-4 shadow-md sm:max-w-md sm:rounded-lg">
                {children}
            </div>
        </div>
    );
}
