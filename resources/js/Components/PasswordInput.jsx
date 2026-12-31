import { forwardRef, useState } from "react";
import { Eye, EyeOff } from "lucide-react";
import TextInput from "@/Components/TextInput";

// 目のアイコンで、入力したパスワードを表示・非表示にできる入力欄
export default forwardRef(function PasswordInput(
    { label = "パスワード", className = "", ...props },
    ref
) {
    const [visible, setVisible] = useState(false);
    const Icon = visible ? EyeOff : Eye;

    return (
        <div className={`relative ${className}`}>
            <TextInput
                {...props}
                ref={ref}
                type={visible ? "text" : "password"}
                className="block w-full pr-12"
            />
            <button
                type="button"
                onClick={() => setVisible(!visible)}
                aria-label={`${label}を${visible ? "隠す" : "表示する"}`}
                className="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-md text-gray-500 hover:text-gray-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
            >
                <Icon className="h-5 w-5" aria-hidden="true" />
            </button>
        </div>
    );
});
