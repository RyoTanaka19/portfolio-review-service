<?php

namespace App\Helpers;

class SearchText
{
    /** 検索に使える文字かどうか（配列や、壊れた文字は使えない） */
    public static function isValid(mixed $value): bool
    {
        return is_string($value) && mb_check_encoding($value, 'UTF-8') && ! str_contains($value, "\0");
    }

    /** 「この文字を含む」を探す形にする（% と _ は、ただの文字として探す） */
    public static function contains(string $value): string
    {
        return '%'.addcslashes($value, '%_\\').'%';
    }
}
