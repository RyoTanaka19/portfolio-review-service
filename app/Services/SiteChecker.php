<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * 作品のサイトが、もう開けなくなっているかを確かめる
 *
 * 動いているサイトを「開けない」と間違えないように、はっきりわかるときだけ true にする。
 * 返事が遅い・混んでいるなどは、無料のサーバーが起きるのを待っているだけのことがあるので false にする
 */
class SiteChecker extends SafeSiteClient
{
    private const TIMEOUT_SECONDS = 3;

    private const CACHE_SECONDS = 300; // 同じサイトを何度も見に行かない

    // curl の失敗の番号（ドメインがない・つながらない・安全な接続ができない）
    private const GONE_ERRORS = [CURLE_COULDNT_RESOLVE_HOST, CURLE_COULDNT_CONNECT, CURLE_SSL_CONNECT_ERROR];

    public function isGone(string $url): bool
    {
        return Cache::remember('site-gone:'.hash('sha256', $url), self::CACHE_SECONDS, fn () => $this->check($url));
    }

    private function check(string $url): bool
    {
        try {
            [$response] = $this->open($url, self::TIMEOUT_SECONDS) ?? [null];

            // 作品を消すと、Render や Vercel などは 404 を返す
            return in_array($response?->status(), [404, 410], true);
        } catch (HostNotFoundException) {
            return true;
        } catch (Throwable $e) {
            return in_array($this->curlError($e), self::GONE_ERRORS, true);
        }
    }

    private function curlError(?Throwable $e): ?int
    {
        for (; $e !== null; $e = $e->getPrevious()) {
            if (method_exists($e, 'getHandlerContext')) {
                return $e->getHandlerContext()['errno'] ?? null;
            }
        }

        return null;
    }
}
