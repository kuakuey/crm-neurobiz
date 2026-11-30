<?php

namespace App\Support;

class TextFormatter
{
    public static function linkify(?string $text): string
    {
        if ($text === null || $text === '') {
            return '';
        }

        $escaped = e($text);

        return (string) preg_replace_callback(
            '/\bhttps?:\/\/[^\s<]+/i',
            function (array $matches): string {
                $url = rtrim($matches[0], '.,);]!?"\'');
                $trailing = substr($matches[0], strlen($url));

                return '<a href="'.$url.'" target="_blank" rel="noopener noreferrer" class="text-teal-700 underline break-all">'.$url.'</a>'.$trailing;
            },
            $escaped
        );
    }
}
