<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginReturn;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use App\Http\Requests\Auth\RegisterRequest;

class RegisteredUserController extends Controller
{
    /** 同じ接続元から、1時間に登録できる数 */
    private const MAX_PER_HOUR = 10;

    /**
     * 新規登録ページを表示
     */
    public function create(Request $request): Response
    {
        LoginReturn::remember($request->integer('portfolio'));

        // Inertiaを使ってフロントの Auth/Register ページを返す
        return Inertia::render('Auth/Register');
    }

    /**
     * ユーザー登録処理
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        // 入力の間違いは数えず、登録する分だけを数える
        // 公開先（Render）では Cloudflare が間に入るため、本人の接続元は CF-Connecting-IP で受け取る
        $key = 'register:'.($request->header('CF-Connecting-IP') ?: $request->ip());
        if (RateLimiter::hit($key, 60 * 60) > self::MAX_PER_HOUR) {
            throw ValidationException::withMessages([
                'email' => '登録の回数が多すぎます。時間をおいて、もう一度お試しください。',
            ]);
        }

        // 新しいユーザーを作成（パスワードはハッシュ化して保存）
        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // ユーザー登録イベントを発火（メール認証などのリスナーがあれば実行される）
        event(new Registered($user));

        // 作成したユーザーをそのままログイン状態にする
        Auth::login($user);

        // 登録完了後、見ていた作品か、ポートフォリオ一覧にリダイレクト + フラッシュメッセージ
        return LoginReturn::redirect()
            ->with('flash', ['success' => '新規登録が完了しました']);
    }
}
