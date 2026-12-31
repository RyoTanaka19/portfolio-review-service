<?php

namespace App\Services;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * 作品のサイトから、OGP画像のURLを取得する
 *
 * 利用者が入力したURLにサーバーからアクセスするため、
 * 社内やサーバー内部のアドレスには行かないようにする（SSRF対策）
 */
class OgImageFetcher
{
    private const TIMEOUT_SECONDS = 5; // 転送先も含めた合計

    private const MAX_REDIRECTS = 3;

    private const MAX_BYTES = 2 * 1024 * 1024;

    /**
     * 取得できないときは null を返す（投稿は止めない）
     */
    public function fetch(string $url): ?string
    {
        try {
            $deadline = microtime(true) + self::TIMEOUT_SECONDS;

            // 転送先も毎回確かめるため、転送は自動にせず1回ずつたどる
            for ($i = 0; $i <= self::MAX_REDIRECTS; $i++) {
                $ip = $this->safeIp($url);
                $remaining = $deadline - microtime(true);

                if ($ip === null || $remaining <= 0) {
                    return null;
                }

                $response = $this->get($url, $ip, $remaining);

                if (! $response->redirect()) {
                    return $response->ok() ? $this->findImage($response->body(), $url) : null;
                }

                $url = $this->absoluteUrl($url, $response->header('Location'));
            }
        } catch (Throwable) {
            // つながらない・時間切れ・大きすぎる・URLの形がおかしいとき
        }

        return null;
    }

    /**
     * ホスト名からIPアドレスを調べる
     *
     * @return string[]
     */
    protected function resolve(string $host): array
    {
        return gethostbynamel($host) ?: [];
    }

    /**
     * アクセスしてよいURLなら、接続先のIPアドレスを返す
     */
    private function safeIp(string $url): ?string
    {
        $parts = parse_url($url) ?: [];
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? '';
        $port = $parts['port'] ?? null;

        if (! in_array($scheme, ['http', 'https'], true)
            || ! preg_match('/\A[a-z0-9_-]+(\.[a-z0-9_-]+)*\z/i', $host)
            || isset($parts['user'])
            || ($port !== null && $port !== $this->defaultPort($scheme))) {
            return null;
        }

        $ips = $this->resolve($host);

        // 1つでも内部のアドレスが混ざっていたら行かない
        foreach ($ips as $ip) {
            if (! $this->isPublic($ip)) {
                return null;
            }
        }

        return $ips[0] ?? null;
    }

    private function isPublic(string $ip): bool
    {
        $isGlobal = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) !== false;

        return $isGlobal && (int) $ip < 224; // 224以上は一斉送信用・予約
    }

    private function defaultPort(string $scheme): int
    {
        return $scheme === 'https' ? 443 : 80;
    }

    private function get(string $url, string $ip, float $timeout)
    {
        $scheme = strtolower(parse_url($url, PHP_URL_SCHEME));
        $host = parse_url($url, PHP_URL_HOST);

        return Http::timeout($timeout)
            ->connectTimeout($timeout)
            ->withOptions([
                'allow_redirects' => false,
                'decode_content' => false,
                'proxy' => '',
                // 確かめたあとに接続先を変えられないよう、確かめたIPアドレスに固定する
                'curl' => [CURLOPT_RESOLVE => ["{$host}:{$this->defaultPort($scheme)}:{$ip}"]],
                'progress' => function ($total, $downloaded) {
                    if ($downloaded > self::MAX_BYTES) {
                        throw new RuntimeException('ページが大きすぎます');
                    }
                },
            ])
            ->get($url);
    }

    private function findImage(string $html, string $pageUrl): ?string
    {
        if (trim($html) === '') {
            return null;
        }

        $dom = new \DOMDocument();
        @$dom->loadHTML($html, LIBXML_NONET);

        foreach ($dom->getElementsByTagName('meta') as $meta) {
            $key = $meta->getAttribute('property') ?: $meta->getAttribute('name');
            $content = trim($meta->getAttribute('content'));

            if (strtolower($key) === 'og:image' && $content !== '') {
                $image = $this->absoluteUrl($pageUrl, $content);

                return preg_match('#\Ahttps?://#i', $image) && strlen($image) <= 2048 ? $image : null;
            }
        }

        return null;
    }

    private function absoluteUrl(string $base, string $url): string
    {
        return (string) UriResolver::resolve(new Uri($base), new Uri($url));
    }
}
