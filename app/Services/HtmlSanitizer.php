<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Sanitizer HTML sederhana berbasis allowlist.
 *
 * Dipakai untuk naskah soal, opsi jawaban, pasangan menjodohkan, dan
 * pembahasan. Semua HTML disimpan sudah bersih; saat ditampilkan boleh
 * dirender apa adanya.
 */
final class HtmlSanitizer
{
    /** @var array<string, true> */
    private const ALLOWED_TAGS = [
        'p' => true,
        'br' => true,
        'strong' => true,
        'b' => true,
        'em' => true,
        'i' => true,
        'u' => true,
        's' => true,
        'ul' => true,
        'ol' => true,
        'li' => true,
        'sub' => true,
        'sup' => true,
        'blockquote' => true,
        'code' => true,
        'pre' => true,
        'h1' => true,
        'h2' => true,
        'h3' => true,
        'table' => true,
        'thead' => true,
        'tbody' => true,
        'tr' => true,
        'th' => true,
        'td' => true,
        'h4' => true,
        // Tabel dipakai soal hasil impor Word (daftar pasangan, data pengamatan).
        'table' => true,
        'thead' => true,
        'tbody' => true,
        'tfoot' => true,
        'tr' => true,
        'td' => true,
        'th' => true,
        // span/div hanya untuk pembungkus rumus OMML dan perataan teks.
        'span' => true,
        'div' => true,
    ];

    /**
     * Kelas CSS yang boleh dipertahankan. Semua kelas lain dibuang agar
     * konten impor tidak dapat menyusupkan gaya dari luar sistem.
     *
     * @var array<string, true>
     */
    private const ALLOWED_CLASSES = [
        'q-table' => true,
        'ta-center' => true,
        'ta-right' => true,
        'ta-justify' => true,
        'm-math' => true,
        'm-math-block' => true,
        'm-frac' => true,
        'm-num' => true,
        'm-den' => true,
        'm-script' => true,
        'm-sqrt' => true,
        'm-root-index' => true,
        'm-radic' => true,
        'm-radicand' => true,
        'm-delim' => true,
        'm-nary' => true,
        'm-nary-op' => true,
        'm-lim' => true,
        'm-nary-body' => true,
        'm-func' => true,
        'm-fname' => true,
        'm-fbody' => true,
        'm-limit' => true,
        'm-limit-base' => true,
        'm-acc' => true,
        'm-acc-mark' => true,
        'm-bar' => true,
        'm-bar-bottom' => true,
        'm-matrix' => true,
        'm-eqarr' => true,
        'm-box' => true,
        'm-group' => true,
        'm-text' => true,
    ];

    /** Tag yang seluruh isinya harus dibuang, bukan hanya tag-nya. */
    private const DROP_WITH_CONTENT = [
        'script' => true,
        'style' => true,
        'iframe' => true,
        'object' => true,
        'embed' => true,
        'form' => true,
        'input' => true,
        'textarea' => true,
        'select' => true,
        'button' => true,
        'svg' => true,
        'math' => true,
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

        $wrapped = '<div id="sanitizer-root">' . $html . '</div>';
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
            if ($child instanceof \DOMElement && $child->getAttribute('id') === 'sanitizer-root') {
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

    /**
     * Normalisasi input guru: teks polos diubah menjadi paragraf HTML,
     * sedangkan HTML yang sudah ada dibersihkan dengan allowlist.
     */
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

    /**
     * Ubah teks biasa menjadi HTML aman (paragraf + baris baru).
     */
    public static function fromPlainText(?string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim((string)$text));
        if ($text === '') {
            return '';
        }

        $paragraphs = preg_split('/\n{2,}/', $text) ?: [$text];
        $parts = [];
        foreach ($paragraphs as $paragraph) {
            $direction = preg_match('/\p{Arabic}/u', $paragraph) === 1 ? ' dir="auto"' : '';
            $formatted = MathText::convert($paragraph);
            $parts[] = '<p' . $direction . '>' . nl2br($formatted, false) . '</p>';
        }

        return implode('', $parts);
    }

    /**
     * Ambil representasi teks biasa dari HTML tersanitasi.
     */
    public static function toPlainText(?string $html): string
    {
        $html = (string)$html;
        $html = preg_replace('#<(br|/p|/li|/h[1-6])\s*/?>#i', "\n", $html) ?? $html;

        // Rumus menyimpan teks aslinya di data-plain. Pakai padanan itu agar
        // daftar soal dan form edit tidak menampilkan "12" untuk 1/2.
        if (strpos($html, 'data-plain=') !== false && class_exists(\DOMDocument::class)) {
            $doc = new \DOMDocument('1.0', 'UTF-8');
            $previous = libxml_use_internal_errors(true);
            $doc->loadHTML(
                '<?xml encoding="UTF-8"><div id="plain-root">' . $html . '</div>',
                LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
            );
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            $root = null;
            foreach ($doc->childNodes as $child) {
                if ($child instanceof \DOMElement && $child->getAttribute('id') === 'plain-root') {
                    $root = $child;
                    break;
                }
            }

            if ($root !== null) {
                $marks = [];
                foreach ($root->getElementsByTagName('*') as $node) {
                    if ($node->hasAttribute('data-plain')) {
                        $marks[] = $node;
                    }
                }
                foreach ($marks as $node) {
                    $node->parentNode?->replaceChild($doc->createTextNode($node->getAttribute('data-plain')), $node);
                }
                $html = '';
                foreach ($root->childNodes as $child) {
                    $html .= $doc->saveHTML($child);
                }
            }
        }

        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+/u", ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/u", "\n\n", $text) ?? $text;

        return trim($text);
    }

    public static function isEmpty(?string $html): bool
    {
        return self::toPlainText($html) === '';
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
                    // Tag tidak dikenal: bersihkan isinya dulu, lalu buang pembungkusnya.
                    self::cleanNode($child);
                    $fragment = $child->ownerDocument->createDocumentFragment();
                    while ($child->firstChild !== null) {
                        $fragment->appendChild($child->firstChild);
                    }
                    $node->replaceChild($fragment, $child);
                } else {
                    self::cleanAttributes($child);
                    self::cleanNode($child);
                }
            } elseif ($child instanceof \DOMComment) {
                $node->removeChild($child);
            }

            $child = $next;
        }
    }

    /**
     * Pertahankan hanya atribut yang aman dan dikenal: arah teks (RTL),
     * kelas pembungkus rumus/perataan, padanan teks rumus untuk penilaian,
     * serta span sel tabel.
     */
    private static function cleanAttributes(\DOMElement $element): void
    {
        $tag = strtolower($element->tagName);
        $keep = [];

        if ($element->hasAttribute('dir')) {
            $dir = strtolower(trim($element->getAttribute('dir')));
            if (in_array($dir, ['rtl', 'ltr', 'auto'], true)) {
                $keep['dir'] = $dir;
            }
        }

        if ($element->hasAttribute('data-plain')) {
            $plain = trim($element->getAttribute('data-plain'));
            if ($plain !== '' && mb_strlen($plain) <= 200 && preg_match('/[\x00-\x1F]/', $plain) !== 1) {
                $keep['data-plain'] = $plain;
            }
        }

        if ($element->hasAttribute('class')) {
            $classes = [];
            foreach (preg_split('/\s+/', trim($element->getAttribute('class'))) ?: [] as $class) {
                if ($class !== '' && isset(self::ALLOWED_CLASSES[$class])) {
                    $classes[] = $class;
                }
            }
            if ($classes !== []) {
                $keep['class'] = implode(' ', array_unique($classes));
            }
        }

        if (in_array($tag, ['td', 'th'], true)) {
            foreach (['colspan', 'rowspan'] as $attribute) {
                if (!$element->hasAttribute($attribute)) {
                    continue;
                }
                $value = (int)$element->getAttribute($attribute);
                if ($value >= 1 && $value <= 50) {
                    $keep[$attribute] = (string)$value;
                }
            }
        }

        while ($element->attributes->length > 0) {
            $element->removeAttributeNode($element->attributes->item(0));
        }
        foreach ($keep as $name => $value) {
            $element->setAttribute($name, $value);
        }
    }
}
