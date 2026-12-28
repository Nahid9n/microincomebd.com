<?php

namespace App\Support;

class Text
{
    /** Escapes everything first, then turns http(s) addresses into links. */
    public static function linkify(string $text): string
    {
        $safe = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        return preg_replace('~https?://[^\s<]+~i', '<a href="$0" target="_blank" rel="noopener noreferrer nofollow ugc">$0</a>', $safe);
    }
}
