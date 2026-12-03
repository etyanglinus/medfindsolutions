<?php

namespace App\Support;

use Illuminate\Support\Str;

class AboutPageContent
{
    public static function render(?string $html): string
    {
        $html ??= '';

        // The paste editor stores escaped text in paragraphs. Leave existing rich HTML intact.
        if ($html !== strip_tags($html, '<p><br>')) {
            return $html;
        }

        $text = preg_replace('/<br\s*\/?>\r?\n?/i', "\n", $html);
        $text = preg_replace('/<\/p>\s*/i', "\n\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if (!preg_match('/\*\*\S|^(?:#{1,6}[ \t]+|[-*][ \t]+|---[ \t]*$)/m', $text)) {
            return $html;
        }

        // Word-to-text pastes often use standalone bold lines for section headings.
        $text = preg_replace('/^\*\*([^*\r\n]+)\*\*[ \t]*$/m', '## $1', $text);

        return Str::markdown(trim($text), [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);
    }

    public static function hasHeading(string $html, string $heading): bool
    {
        return preg_match('/<h[2-6]\b[^>]*>\s*'.preg_quote($heading, '/').'\s*<\/h[2-6]>/i', $html) === 1;
    }
}
