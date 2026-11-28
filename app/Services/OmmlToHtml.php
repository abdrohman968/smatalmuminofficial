<?php

declare(strict_types=1);

namespace App\Services;

use DOMElement;

/**
 * Konversi Office Math (OMML) dari Word menjadi HTML yang dapat dirender
 * tanpa JavaScript: pecahan, pangkat/indeks, akar, sigma/integral, aksen,
 * matriks, dan delimiter.
 */
final class OmmlToHtml
{
    private const NS_M = 'http://schemas.openxmlformats.org/officeDocument/2006/math';
    private const NS_W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    public static function convert(DOMElement $math): string
    {
        return self::children($math);
    }

    private static function children(DOMElement $node): string
    {
        $html = '';
        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $html .= self::node($child);
            }
        }
        return $html;
    }

    private static function node(DOMElement $el): string
    {
        return match ($el->localName) {
            'r' => self::run($el),
            't' => htmlspecialchars($el->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            'f' => self::fraction($el),
            'sSup' => self::script($el, 'sup'),
            'sSub' => self::script($el, 'sub'),
            'sSubSup' => self::script($el, 'both'),
            'sPre' => self::preScript($el),
            'rad' => self::radical($el),
            'd' => self::delimiter($el),
            'nary' => self::nary($el),
            'func' => self::func($el),
            'limLow' => self::limit($el, 'sub'),
            'limUpp' => self::limit($el, 'sup'),
            'acc' => self::accent($el),
            'bar' => self::bar($el),
            'm' => self::matrix($el),
            'eqArr' => self::equationArray($el),
            'box', 'borderBox' => '<span class="m-box">' . self::children($el) . '</span>',
            'groupChr' => self::groupChar($el),
            'phant' => self::children($el),
            'oMath', 'oMathPara', 'e', 'num', 'den', 'sup', 'sub', 'lim', 'fName', 'deg', 'mr' => self::children($el),
            default => self::children($el),
        };
    }

    private static function run(DOMElement $run): string
    {
        $bold = false;
        $italic = false;
        $plain = false;

        $rPr = self::childNS($run, self::NS_M, 'rPr');
        if ($rPr !== null) {
            $sty = self::child($rPr, 'sty');
            $styVal = $sty !== null ? strtolower(self::val($sty)) : '';
            $plain = $styVal === 'p';
            $bold = $styVal === 'b' || $styVal === 'bi';
            $italic = $styVal === 'i' || $styVal === 'bi';
        }

        $wRPr = self::childNS($run, self::NS_W, 'rPr');
        if ($wRPr !== null) {
            if (self::childNS($wRPr, self::NS_W, 'b') !== null) {
                $bold = true;
            }
            if (self::childNS($wRPr, self::NS_W, 'i') !== null) {
                $italic = true;
            }
        }

        $html = '';
        foreach ($run->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }
            $name = $child->localName;
            if ($name === 't') {
                $html .= htmlspecialchars($child->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            } elseif ($name === 'br') {
                $html .= '<br>';
            } elseif ($name === 'rPr') {
                continue;
            } else {
                $html .= self::node($child);
            }
        }

        if ($html === '') {
            return '';
        }
        if ($italic) {
            $html = '<em>' . $html . '</em>';
        }
        if ($bold) {
            $html = '<strong>' . $html . '</strong>';
        }
        if ($plain) {
            $html = '<span class="m-text">' . $html . '</span>';
        }
        return $html;
    }

    private static function fraction(DOMElement $f): string
    {
        $num = self::child($f, 'num');
        $den = self::child($f, 'den');
        return '<span class="m-frac">'
            . '<span class="m-num">' . ($num !== null ? self::children($num) : '') . '</span>'
            . '<span class="m-den">' . ($den !== null ? self::children($den) : '') . '</span>'
            . '</span>';
    }

    private static function script(DOMElement $el, string $kind): string
    {
        $base = self::child($el, 'e');
        $sub = self::child($el, 'sub');
        $sup = self::child($el, 'sup');

        $html = '<span class="m-script">' . ($base !== null ? self::children($base) : '');
        if ($kind === 'sub' || $kind === 'both') {
            $html .= '<sub>' . ($sub !== null ? self::children($sub) : '') . '</sub>';
        }
        if ($kind === 'sup' || $kind === 'both') {
            $html .= '<sup>' . ($sup !== null ? self::children($sup) : '') . '</sup>';
        }
        return $html . '</span>';
    }

    private static function preScript(DOMElement $el): string
    {
        $base = self::child($el, 'e');
        $sub = self::child($el, 'sub');
        $sup = self::child($el, 'sup');
        return '<span class="m-script">'
            . '<sub>' . ($sub !== null ? self::children($sub) : '') . '</sub>'
            . '<sup>' . ($sup !== null ? self::children($sup) : '') . '</sup>'
            . ($base !== null ? self::children($base) : '')
            . '</span>';
    }

    private static function radical(DOMElement $rad): string
    {
        $e = self::child($rad, 'e');
        $deg = self::child($rad, 'deg');
        $degPr = self::child($rad, 'radPr');
        $hideDeg = false;
        if ($degPr !== null) {
            $hide = self::child($degPr, 'degHide');
            $hideDeg = $hide !== null && self::val($hide) !== '0' && self::val($hide) !== 'false';
        }
        $degHtml = ($deg !== null && !$hideDeg) ? self::children($deg) : '';

        return '<span class="m-sqrt">'
            . ($degHtml !== '' ? '<sup class="m-root-index">' . $degHtml . '</sup>' : '')
            . '<span class="m-radic">√</span>'
            . '<span class="m-radicand">' . ($e !== null ? self::children($e) : '') . '</span>'
            . '</span>';
    }

    private static function delimiter(DOMElement $d): string
    {
        $beg = '(';
        $end = ')';
        $sep = '|';

        $dPr = self::child($d, 'dPr');
        if ($dPr !== null) {
            $begEl = self::child($dPr, 'begChr');
            $endEl = self::child($dPr, 'endChr');
            $sepEl = self::child($dPr, 'sepChr');
            if ($begEl !== null) {
                $beg = self::chrValue(self::val($begEl));
            }
            if ($endEl !== null) {
                $end = self::chrValue(self::val($endEl));
            }
            if ($sepEl !== null) {
                $sep = self::chrValue(self::val($sepEl));
            }
        }

        $parts = [];
        foreach ($d->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'e') {
                $parts[] = self::children($child);
            }
        }

        return '<span class="m-delim">'
            . htmlspecialchars($beg, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . implode(htmlspecialchars($sep, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), $parts)
            . htmlspecialchars($end, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</span>';
    }

    private static function nary(DOMElement $nary): string
    {
        $chr = '∫';
        $subHide = false;
        $supHide = false;

        $naryPr = self::child($nary, 'naryPr');
        if ($naryPr !== null) {
            $chrEl = self::child($naryPr, 'chr');
            if ($chrEl !== null) {
                $chr = self::chrValue(self::val($chrEl)) ?: '∫';
            }
            $subHideEl = self::child($naryPr, 'subHide');
            $subHide = $subHideEl !== null && self::val($subHideEl) !== '0';
            $supHideEl = self::child($naryPr, 'supHide');
            $supHide = $supHideEl !== null && self::val($supHideEl) !== '0';
        }

        $sub = self::child($nary, 'sub');
        $sup = self::child($nary, 'sup');
        $e = self::child($nary, 'e');

        $limits = '';
        if (!$subHide && $sub !== null) {
            $limits .= '<sub>' . self::children($sub) . '</sub>';
        }
        if (!$supHide && $sup !== null) {
            $limits .= '<sup>' . self::children($sup) . '</sup>';
        }

        return '<span class="m-nary">'
            . '<span class="m-nary-op">' . htmlspecialchars($chr, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</span>'
            . ($limits !== '' ? '<span class="m-lim">' . $limits . '</span>' : '')
            . '<span class="m-nary-body">' . ($e !== null ? self::children($e) : '') . '</span>'
            . '</span>';
    }

    private static function func(DOMElement $func): string
    {
        $name = self::child($func, 'fName');
        $e = self::child($func, 'e');
        return '<span class="m-func">'
            . '<span class="m-fname">' . ($name !== null ? self::children($name) : '') . '</span>'
            . '<span class="m-fbody">' . ($e !== null ? self::children($e) : '') . '</span>'
            . '</span>';
    }

    private static function limit(DOMElement $el, string $kind): string
    {
        $base = self::child($el, 'e');
        $lim = self::child($el, 'lim');
        $limHtml = $lim !== null ? self::children($lim) : '';
        return '<span class="m-limit">'
            . ($kind === 'sub' ? '<span class="m-limit-base">' . ($base !== null ? self::children($base) : '') . '</span><sub>' . $limHtml . '</sub>'
                : '<span class="m-limit-base">' . ($base !== null ? self::children($base) : '') . '</span><sup>' . $limHtml . '</sup>')
            . '</span>';
    }

    private static function accent(DOMElement $acc): string
    {
        $chr = '^';
        $accPr = self::child($acc, 'accPr');
        if ($accPr !== null) {
            $chrEl = self::child($accPr, 'chr');
            if ($chrEl !== null) {
                $chr = self::chrValue(self::val($chrEl)) ?: '^';
            }
        }
        $e = self::child($acc, 'e');
        return '<span class="m-acc">'
            . ($e !== null ? self::children($e) : '')
            . '<sup class="m-acc-mark">' . htmlspecialchars($chr, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</sup>'
            . '</span>';
    }

    private static function bar(DOMElement $bar): string
    {
        $pos = 'top';
        $barPr = self::child($bar, 'barPr');
        if ($barPr !== null) {
            $posEl = self::child($barPr, 'pos');
            if ($posEl !== null) {
                $pos = strtolower(self::val($posEl));
            }
        }
        $e = self::child($bar, 'e');
        return '<span class="' . ($pos === 'bot' ? 'm-bar-bottom' : 'm-bar') . '">'
            . ($e !== null ? self::children($e) : '')
            . '</span>';
    }

    private static function matrix(DOMElement $matrix): string
    {
        $rows = '';
        foreach ($matrix->childNodes as $child) {
            if (!$child instanceof DOMElement || $child->localName !== 'mr') {
                continue;
            }
            $cells = '';
            foreach ($child->childNodes as $cell) {
                if ($cell instanceof DOMElement && $cell->localName === 'e') {
                    $cells .= '<td>' . self::children($cell) . '</td>';
                }
            }
            if ($cells !== '') {
                $rows .= '<tr>' . $cells . '</tr>';
            }
        }

        if ($rows === '') {
            return self::children($matrix);
        }

        return '<span class="m-matrix"><table><tbody>' . $rows . '</tbody></table></span>';
    }

    private static function equationArray(DOMElement $eqArr): string
    {
        $rows = [];
        foreach ($eqArr->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'e') {
                $rows[] = self::children($child);
            }
        }
        return '<span class="m-eqarr">' . implode('<br>', $rows) . '</span>';
    }

    private static function groupChar(DOMElement $el): string
    {
        $chr = '';
        $pr = self::child($el, 'groupChrPr');
        if ($pr !== null) {
            $chrEl = self::child($pr, 'chr');
            if ($chrEl !== null) {
                $chr = self::chrValue(self::val($chrEl));
            }
        }
        $e = self::child($el, 'e');
        $content = $e !== null ? self::children($e) : '';
        if ($chr === '') {
            return $content;
        }
        $escaped = htmlspecialchars($chr, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<span class="m-group">' . $escaped . $content . $escaped . '</span>';
    }

    private static function child(DOMElement $parent, string $localName): ?DOMElement
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $localName) {
                return $child;
            }
        }
        return null;
    }

    private static function childNS(DOMElement $parent, string $ns, string $localName): ?DOMElement
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->namespaceURI === $ns && $child->localName === $localName) {
                return $child;
            }
        }
        return null;
    }

    private static function val(DOMElement $el): string
    {
        $value = $el->getAttributeNS(self::NS_M, 'val');
        if ($value === '') {
            $value = $el->getAttribute('m:val');
        }
        if ($value === '') {
            $value = $el->getAttribute('val');
        }
        return trim($value);
    }

    private static function chrValue(string $value): string
    {
        if ($value === '') {
            return '';
        }
        if (preg_match('/^[0-9A-Fa-f]{4,6}$/', $value) === 1) {
            return mb_chr((int)hexdec($value), 'UTF-8') ?: '';
        }
        return $value;
    }
}
