<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Sanitizer untuk konten halaman dan berita.
 *
 * Berbeda dari HtmlSanitizer milik bank soal, sanitizer ini mengizinkan
 * tautan, gambar, dan tabel sederhana karena konten situs memang butuh
 * keduanya. Atribut tetap dibatasi secara ketat dan URL berbahaya dibuang.
 */
final class ContentSanitizer
{
    /** @var array<string, true> */
    private const ALLOWED_TAGS = [
        'p' => true, 'br' => true, 'hr' => true,
        'strong' => true, 'b' => true, 'em' => true, 'i' => true,
        'u' => true, 's' => true, 'small' => true,
        'ul' => true, 'ol' => true, 'li' => true,
        'blockquote' => true, 'cite' => true,
        'code' => true, 'pre' => true,
        'h2' => true, 'h3' => true, 'h4' => true, 'h5' => true,
        'a' => true, 'img' => true, 'figure' => true, 'figcaption' => true,
        'table' => true, 'thead' => true, 'tbody' => true, 'tfoot' => true,
        'tr' => true, 'th' => true, 'td' => true, 'caption' => true,
        'dl' => true, 'dt' => true, 'dd' => true,
    ];

    /** @var array<string, true> */
    private const DROP_WITH_CONTENT = [
        'script' => true, 'style' => true, 'iframe' => true, 'object' => true,
        'embed' => true, 'form' => true, 'input' => true, 'textarea' => true,
        'select' => true, 'button' => true, 'svg' => true, 'math' => true,
        'noscript' => true, 'template' => true, 'video' => true, 'audio' => true,
        'canvas' => true,
    ];

    /** @var array<string, array<string, true>> */
    private const ALLOWED_ATTRS = [
        'a' => ['href' => true, 'title' => true, 'target' => true, 'rel' => true],
        'img' => ['src' => true, 'alt' => true, 'width' => true, 'height' => true, 'loading' => true],
        'th' => ['colspan' => true, 'rowspan' => true, 'scope' => true],
        'td' => ['colspan' => true, 'rowspan' => true],
    ];

    public static function sanitize(?string $html): string
    {
        $html = trim((string)$html);
        if ($html === '') {
            return '';
        }

        if (!class_exists(\DOMDocument::class)) {
            return self::fromPlainText($html);
        }

        $wrapped = '<div id="content-sanitizer-root">' . $html . '</div>';
        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="UTF-8">' . $wrapped,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = null;
        foreach ($doc->childNodes as $child) {
            if ($child instanceof \DOMElement && $child->getAttribute('id') === 'content-sanitizer-root') {
                $root = $child;
                break;
            }
        }
        if ($root === null) {
            return self::fromPlainText($html);
        }

        self::cleanNode($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    public static function toHtml(?string $input): string
    {
        $input = trim((string)$input);
        if ($input === '') {
            return '';
        }

        if (strip_tags($input) === $input) {
            return self::fromPlainText($input);
        }

        return self::sanitize($input);
    }

    public static function fromPlainText(?string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim((string)$text));
        if ($text === '') {
            return '';
        }

        $paragraphs = preg_split('/\n{2,}/', $text) ?: [$text];
        $parts = [];
        foreach ($paragraphs as $paragraph) {
            $escaped = nl2br(htmlspecialchars($paragraph, ENT_QUOTES, 'UTF-8'), false);
            $parts[] = '<p>' . $escaped . '</p>';
        }

        return implode('', $parts);
    }

    public static function toPlainText(?string $html): string
    {
        $html = (string)$html;
        $html = preg_replace('#<(br|/p|/li|/h[1-6]|/tr|/blockquote)\s*/?>#i', "\n", $html) ?? $html;
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+/u", ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? $text;

        return trim($text);
    }

    public static function excerpt(?string $html, int $limit = 180): string
    {
        $text = self::toPlainText($html);
        if ($text === '') {
            return '';
        }

        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $cut = mb_substr($text, 0, $limit);
        $space = mb_strrpos($cut, ' ');
        if ($space !== false && $space > (int)($limit * 0.6)) {
            $cut = mb_substr($cut, 0, $space);
        }

        return rtrim($cut, " \t\n\r\0\x0B.,;:") . '...';
    }

    private static function cleanNode(\DOMNode $node): void
    {
        $child = $node->firstChild;
        while ($child !== null) {
            $next = $child->nextSibling;

            if ($child instanceof \DOMElement) {
                $tag = strtolower($child->tagName);

                if (isset(self::DROP_WITH_CONTENT[$tag])) {
                    $node->removeChild($child);
                } elseif (!isset(self::ALLOWED_TAGS[$tag])) {
                    self::cleanNode($child);
                    $fragment = $child->ownerDocument->createDocumentFragment();
                    while ($child->firstChild !== null) {
                        $fragment->appendChild($child->firstChild);
                    }
                    $node->replaceChild($fragment, $child);
                } else {
                    self::cleanAttributes($child, $tag);
                    self::cleanNode($child);
                }
            } elseif ($child instanceof \DOMComment) {
                $node->removeChild($child);
            }

            $child = $next;
        }
    }

    private static function cleanAttributes(\DOMElement $element, string $tag): void
    {
        $allowed = self::ALLOWED_ATTRS[$tag] ?? [];
        $attributes = [];
        foreach ($element->attributes as $attribute) {
            $attributes[] = $attribute->nodeName;
        }

        foreach ($attributes as $name) {
            if (!isset($allowed[$name])) {
                $element->removeAttribute($name);
                continue;
            }

            $value = trim((string)$element->getAttribute($name));

            if ($name === 'href') {
                if (!self::isSafeUrl($value)) {
                    $element->removeAttribute($name);
                }
                continue;
            }

            if ($name === 'src') {
                if (!self::isSafeImageUrl($value)) {
                    $element->removeAttribute($name);
                }
                continue;
            }

            if ($name === 'target') {
                if ($value !== '_blank') {
                    $element->removeAttribute($name);
                }
                continue;
            }

            if ($name === 'rel') {
                if (!preg_match('/^[a-z ]+$/i', $value)) {
                    $element->removeAttribute($name);
                }
                continue;
            }

            if ($name === 'loading') {
                if (!in_array($value, ['lazy', 'eager'], true)) {
                    $element->removeAttribute($name);
                }
                continue;
            }

            if (in_array($name, ['width', 'height', 'colspan', 'rowspan'], true)) {
                if (!preg_match('/^\d{1,5}$/', $value)) {
                    $element->removeAttribute($name);
                }
                continue;
            }

            if ($name === 'scope') {
                if (!in_array($value, ['row', 'col', 'rowgroup', 'colgroup'], true)) {
                    $element->removeAttribute($name);
                }
            }
        }

        if ($tag === 'a') {
            $href = $element->getAttribute('href');
            if ($href === '' || $href === '#') {
                return;
            }
            $target = $element->getAttribute('target');
            if ($target === '_blank') {
                $rel = trim($element->getAttribute('rel'));
                $parts = $rel === '' ? [] : preg_split('/\s+/', $rel);
                $parts = array_filter(array_map('strtolower', $parts ?: []));
                foreach (['noopener', 'noreferrer'] as $needed) {
                    if (!in_array($needed, $parts, true)) {
                        $parts[] = $needed;
                    }
                }
                $element->setAttribute('rel', implode(' ', $parts));
            } elseif ($target === '') {
                $element->removeAttribute('rel');
            }
        }

        if ($tag === 'img') {
            if (trim($element->getAttribute('src')) === '') {
                $element->parentNode?->removeChild($element);
                return;
            }
            if (trim($element->getAttribute('alt')) === '') {
                $element->setAttribute('alt', '');
            }
            if (!$element->hasAttribute('loading')) {
                $element->setAttribute('loading', 'lazy');
            }
        }
    }

    private static function isSafeUrl(string $url): bool
    {
        if ($url === '' || $url === '#') {
            return false;
        }

        if (preg_match('#^(https?:)?//#i', $url)) {
            return true;
        }

        return (bool)preg_match('#^(mailto:|tel:|/|\#)#i', $url);
    }

    private static function isSafeImageUrl(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        if (preg_match('#^https?://#i', $url)) {
            return true;
        }

        return (bool)preg_match('#^/(uploads|assets|media)/#i', $url);
    }
}
