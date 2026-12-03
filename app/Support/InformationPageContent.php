<?php

namespace App\Support;

use Illuminate\Support\Str;

class InformationPageContent
{
    public static function document(string $html, string $title, bool $keepTitle = false): string
    {
        $text = self::pastedText($html, '<p><br>');
        if ($text === null) {
            return $html;
        }

        $blocks = [];
        foreach (explode("\n", $text) as $line) {
            $line = trim($line);
            if ($line === '' || preg_match('/^_{5,}$/', $line)) {
                continue;
            }

            $heading = trim($line, '* ');
            if (!$keepTitle && Str::slug(str_replace('&', 'and', $heading)) === Str::slug(str_replace('&', 'and', $title))) {
                continue;
            }

            if (preg_match('/^\d+[.)][ \t]+\S|^\*\*[^*]+\*\*$/', $line)) {
                $blocks[] = '## '.$heading;
            } elseif (preg_match('/^[A-Z]\.[ \t]+\S/', $heading)) {
                $blocks[] = '### '.$heading;
            } elseif (preg_match('/^(?:[•●▪]|[-*])[ \t]+(.+)$/u', $line, $match)) {
                if ($blocks && str_starts_with(end($blocks), '- ')) {
                    $blocks[array_key_last($blocks)] .= "\n- ".$match[1];
                } else {
                    $blocks[] = '- '.$match[1];
                }
            } else {
                $blocks[] = $line;
            }
        }

        return self::markdown(implode("\n\n", $blocks));
    }

    public static function faq(string $html): string
    {
        $text = self::pastedText($html, '<p><br><details><summary>');
        if ($text === null) {
            return self::richFaq($html);
        }

        $sections = preg_split('/^(?:\*\*)?((?:\d+[.)][ \t]+|Q:[ \t]*).+?\?)(?:\*\*)?[ \t]*$/mi', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (count($sections) < 3) {
            return self::markdown($text);
        }

        $intro = trim(array_shift($sections));
        $output = preg_match('/^(?:\*\*)?(?:Frequently Asked Questions(?: \(FAQ\))?|FAQ)(?:\*\*)?$/i', $intro)
            ? ''
            : self::markdown($intro);

        foreach (array_chunk($sections, 2) as [$question, $answer]) {
            $answer = trim(preg_replace('/^---[ \t]*$/m', '', $answer));
            $output .= '<details><summary>'.e($question).'</summary><div class="mf-information__answer">'
                .self::markdown($answer).'</div></details>';
        }

        return $output;
    }

    private static function richFaq(string $html): string
    {
        if (str_contains($html, '<details')) {
            return $html;
        }

        $document = new \DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8"><body>'.$html.'</body>', LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $body = $document->getElementsByTagName('body')->item(0);
        $output = '';
        $answer = null;
        foreach ($body?->childNodes ?? [] as $node) {
            $label = trim($node->textContent);
            if ($node instanceof \DOMElement && preg_match('/^(?:\d+[.)]\s+|Q:\s*).+\?$/i', $label)) {
                if ($answer !== null) {
                    $output .= $answer.'</div></details>';
                }
                $output .= '<details><summary>'.e($label).'</summary><div class="mf-information__answer">';
                $answer = '';
                continue;
            }

            $fragment = $document->saveHTML($node);
            if ($answer === null) {
                $output .= $fragment;
            } elseif ($node->nodeName !== 'hr') {
                $answer .= $fragment;
            }
        }

        return $answer === null ? $html : $output.$answer.'</div></details>';
    }

    private static function pastedText(string $html, string $allowed): ?string
    {
        if ($html !== strip_tags($html, $allowed)) {
            return null;
        }

        $html = preg_replace('/<br\s*\/?>\r?\n?/i', "\n", $html);
        $html = preg_replace('/<\/(?:p|summary|details)>\s*/i', "\n\n", $html);

        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function markdown(string $text): string
    {
        return Str::markdown($text, ['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}
