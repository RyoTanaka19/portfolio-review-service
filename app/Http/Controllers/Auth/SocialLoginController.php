<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SocialLoginController extends Controller
{
    // Google にリダイレクト
    public function redirectToGoogle()
    {
        return Socialite::driver('google')->stateless()->redirect();
    }

    // コールバック処理
    public function handleGoogleCallback()
    {
        try {
            // Googleからユーザー情報を取得
            $googleUser = Socialite::driver('google')->stateless()->user();

            // まず social_id で既存ユーザーを検索
            $user = User::where('social_id', $googleUser->getId())->first();

            if (!$user) {
                // social_id が存在しない場合はメールで既存ユーザーを検索
                $user = User::where('email', $googleUser->getEmail())->first();

                if ($user) {
                    $this->linkGoogle($user, $googleUser->getId());
                } else {
                    // 新規ユーザー作成
                    $user = User::create([
                        'name' => $googleUser->getName() ?? '名無し',
                        'email' => $googleUser->getEmail(),
                        'social_id' => $googleUser->getId(),
                        'password' => bcrypt(Str::random(16)), // Googleログインでは使用しません
                    ]);
                }
            }

            // ログイン
            Auth::login($user);

            return redirect()->intended('/portfolios')
                             ->with('flash', ['success' => 'Googleログインしました']);

        } catch (\Exception $e) {
            \Log::error('Google OAuth Error: ' . $e->getMessage());
            return redirect('/login')->with('error', 'Googleログインに失敗しました');
        }
    }

    /**
     * 同じメールアドレスの登録済みユーザーと、Googleをつなぐ
     *
     * メールアドレスを確認していない登録は、他人が先に作ったものかもしれない。
     * そのため、前のパスワードと、ログイン中の状態を使えなくしてからつなぐ
     */
    private function linkGoogle(User $user, string $googleId): void
    {
        DB::transaction(function () use ($user, $googleId) {
            if (! $user->hasVerifiedEmail()) {
                $user->forceFill([
                    'password' => Hash::make(Str::random(40)),
                    'remember_token' => Str::random(60),
                    'email_verified_at' => now(), // Googleで本人と確認できたため
                ]);
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $user->forceFill(['social_id' => $googleId])->save();
        });
    }
}
