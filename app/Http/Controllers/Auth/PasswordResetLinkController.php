<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PasswordResetLinkController extends Controller
{
    /**
     * パスワードリセットリンク入力画面を表示
     */
    public function create(): Response
    {
        // フラッシュメッセージ 'status' を渡して画面をレンダリング
        return Inertia::render('Auth/ForgotPassword', [
            'status' => session('status'),
        ]);
    }

    /**
     * パスワードリセットリンク送信処理
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // 入力バリデーション（メールアドレス必須・形式チェック）
        $request->validate([
            'email' => 'required|email',
        ], [
            'email.required' => 'メールアドレスは必須です。',
            'email.email' => '正しいメールアドレスを入力してください。',
        ]);

        // 登録があるかを他人が調べられないように、結果にかかわらず同じ文を返す
        // （登録がない・続けて送った・メールを送れなかった、のどれでも同じにする）
        try {
            Password::sendResetLink($request->only('email'));
        } catch (Throwable $e) {
            report($e);
        }

        return back()->with('status', __('passwords.sent'));
    }
}
