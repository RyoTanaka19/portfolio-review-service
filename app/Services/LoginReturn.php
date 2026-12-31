<?php

namespace App\Services;

use App\Models\Portfolio;
use Illuminate\Http\RedirectResponse;

/**
 * 作品の画面からログイン・新規登録に進んだ人を、終わったあとに同じ作品へ戻す
 */
class LoginReturn
{
    private const KEY = 'login_portfolio';

    // 戻り先の作品を覚える（Googleログインは url.intended を使う）
    public static function remember(int $portfolioId): void
    {
        if (Portfolio::whereKey($portfolioId)->exists()) {
            session([self::KEY => $portfolioId, 'url.intended' => route('portfolio.show', $portfolioId)]);
        }
    }

    // 作品の画面を通らずにログインの画面を開いたときは、前に覚えた戻り先を忘れる
    public static function forget(): void
    {
        if (session()->pull(self::KEY)) {
            session()->forget('url.intended');
        }
    }

    public static function redirect(): RedirectResponse
    {
        $portfolioId = session(self::KEY);
        self::forget();

        return $portfolioId ? to_route('portfolio.show', $portfolioId) : to_route('portfolios.index');
    }
}
