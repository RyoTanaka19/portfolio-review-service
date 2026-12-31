// Profile/Edit.jsx

import AppLayout from "@/Layouts/AppLayout";
import { Head } from "@inertiajs/react";
import DeleteUserForm from "./Partials/DeleteUserForm";
import UpdatePasswordForm from "./Partials/UpdatePasswordForm";
import UpdateProfileInformationForm from "./Partials/UpdateProfileInformationForm";

export default function Edit({ mustVerifyEmail, status, usesGoogle }) {
    return (
        <AppLayout>
            <Head title="プロフィール編集" />

            {/* 全体の背景をグレーに */}
            <div className="py-12 bg-gray-100 min-h-screen">
                <div className="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <UpdateProfileInformationForm
                            mustVerifyEmail={mustVerifyEmail}
                            status={status}
                            className="max-w-xl"
                        />
                    </div>

                    {/* Googleの利用者は、今のパスワードを知らないことがあるため出さない */}
                    {!usesGoogle && (
                        <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                            <UpdatePasswordForm className="max-w-xl" />
                        </div>
                    )}

                    <div className="bg-white p-4 shadow sm:rounded-lg sm:p-8">
                        <DeleteUserForm
                            usesGoogle={usesGoogle}
                            className="max-w-xl"
                        />
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
