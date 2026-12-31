<?php

namespace App\Services;

use Throwable;

/**
 * 作品のサイトから、OGP画像のURLを取得する
 */
class OgImageFetcher extends SafeSiteClient
{
    private const TIMEOUT_SECONDS = 5;

    /**
     * 取得できないときは null を返す（投稿は止めない）
     */
    public function fetch(string $url): ?string
    {
        try {
            [$response, $pageUrl] = $this->open($url, self::TIMEOUT_SECONDS) ?? [null, null];

            return $response?->ok() ? $this->findImage($response->body(), $pageUrl) : null;
        } catch (Throwable) {
            // つながらない・時間切れ・大きすぎる・URLの形がおかしいとき
            return null;
        }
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
}
