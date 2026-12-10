<?php

namespace App\Services;

class TiptapTextNormalizer
{
    public function normalize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $text = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\r\n", "\n", $text);
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text) ?? $text;
        $text = preg_replace('/<li[^>]*>/i', '• ', $text) ?? $text;
        $text = preg_replace('/<\/(?:p|div|h[1-6]|li|blockquote|pre)>/i', "\n", $text) ?? $text;
        $text = strip_tags($text);
        $text = preg_replace('/\x{00A0}/u', ' ', $text) ?? $text;
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/ *\n */u', "\n", $text) ?? $text;
        $text = preg_replace("/\n{2,}/u", "\n", $text) ?? $text;

        return trim($text);
    }
}
