<?php

namespace App\Services;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * 作品のサイトに、サーバーから安全にアクセスする
 *
 * 利用者が入力したURLにサーバーからアクセスするため、
 * 社内やサーバー内部のアドレスには行かないようにする（SSRF対策）
 */
abstract class SafeSiteClient
{
    private const MAX_REDIRECTS = 3;

    private const MAX_BYTES = 2 * 1024 * 1024;

    /**
     * サイトを開き、返事と最後のURLを返す（行ってはいけないURL・時間切れ・転送が多すぎるときは null）
     *
     * @param  float  $seconds  転送先も含めた合計の制限時間
     * @return array{Response, string}|null
     */
    protected function open(string $url, float $seconds): ?array
    {
        $deadline = microtime(true) + $seconds;

        // 転送先も毎回確かめるため、転送は自動にせず1回ずつたどる
        for ($i = 0; $i <= self::MAX_REDIRECTS; $i++) {
            $ip = $this->safeIp($url);
            $remaining = $deadline - microtime(true);

            if ($ip === null || $remaining <= 0) {
                return null;
            }

            $response = $this->get($url, $ip, $remaining);

            if (! $response->redirect()) {
                return [$response, $url];
            }

            $url = $this->absoluteUrl($url, $response->header('Location'));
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

    protected function hasIpv6(string $host): bool
    {
        return (bool) @dns_get_record($host, DNS_AAAA);
    }

    /**
     * アクセスしてよいURLなら、接続先のIPアドレスを返す
     *
     * @throws HostNotFoundException 住所（ドメイン）がなくなっているとき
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

        if ($ips === [] && ! $this->hasIpv6($host)) {
            throw new HostNotFoundException;
        }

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

    protected function absoluteUrl(string $base, string $url): string
    {
        return (string) UriResolver::resolve(new Uri($base), new Uri($url));
    }
}
