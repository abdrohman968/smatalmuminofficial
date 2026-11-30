<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use ZipArchive;

/**
 * Membaca file .docx tanpa dependensi eksternal.
 *
 * Menghasilkan daftar blok (paragraf/tabel) dengan HTML yang sudah memuat
 * format tebal, miring, garis bawah, sup/sub, arah RTL, penomoran otomatis
 * Word, tabel, dan rumus OMML (Office Math) yang dikonversi ke HTML.
 */
final class DocxReader
{
    private const NS_W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const NS_M = 'http://schemas.openxmlformats.org/officeDocument/2006/math';
    private const NS_R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private ?ZipArchive $zip = null;
    private ?string $extractDir = null;

    /** @var array<string, string> rId => zip entry path */
    private array $rels = [];

    /** @var array<int, array{abstract:int, levels:array<int, array{start:int, format:string, text:string}>}> */
    private array $numbering = [];

    /** @var array<int, array<int, int>> */
    private array $counters = [];

    /** @var array<string, string> rId => extracted filename */
    private array $extracted = [];

    /** @var array<int, string> */
    private array $imageWarnings = [];

    /**
     * @return array<int, string>
     */
    public function imageWarnings(): array
    {
        return array_values(array_unique($this->imageWarnings));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function read(string $path, ?string $extractDir = null): array
    {
        $this->reset($extractDir);

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new HttpException(422, 'File Word (.docx) tidak dapat dibuka. Pastikan berkas asli berformat .docx (bukan .doc yang hanya diganti nama) dan tidak rusak.');
        }
        $this->zip = $zip;

        $documentXml = $zip->getFromName('word/document.xml');
        if ($documentXml === false) {
            $zip->close();
            throw new HttpException(422, 'Struktur file Word tidak valid: word/document.xml tidak ditemukan.');
        }

        $this->rels = $this->readRelationships($zip);
        $this->numbering = $this->readNumbering($zip);

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $ok = $doc->loadXML($documentXml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$ok) {
            $zip->close();
            throw new HttpException(422, 'Isi file Word tidak dapat dibaca.');
        }

        $xpath = new DOMXPath($doc);
        $xpath->registerNamespace('w', self::NS_W);
        $xpath->registerNamespace('m', self::NS_M);
        $xpath->registerNamespace('r', self::NS_R);

        $body = $xpath->query('//w:body')->item(0);
        if (!$body instanceof DOMElement) {
            $zip->close();
            throw new HttpException(422, 'Isi file Word tidak memiliki body dokumen.');
        }

        $blocks = [];
        foreach ($body->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }
            $blocks = array_merge($blocks, $this->parseBlockElement($child, $xpath));
        }

        $zip->close();
        $this->zip = null;

        return $blocks;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseBlockElement(DOMElement $element, DOMXPath $xpath): array
    {
        $name = $element->localName;
        if ($name === 'p') {
            $block = $this->parseParagraph($element, $xpath);
            return $block !== null ? $this->splitOnBreaks($block) : [];
        }
        if ($name === 'tbl') {
            $block = $this->parseTable($element, $xpath);
            return $block !== null ? [$block] : [];
        }
        if ($name === 'AlternateContent') {
            $choice = $this->firstChild($element, 'Choice');
            if ($choice !== null) {
                $choiceBlocks = $this->parseContainerChildren($choice, $xpath);
                if ($choiceBlocks !== []) {
                    return $choiceBlocks;
                }
            }
            $fallback = $this->firstChild($element, 'Fallback');
            return $fallback !== null ? $this->parseContainerChildren($fallback, $xpath) : [];
        }
        if (in_array($name, ['sdt', 'sdtContent', 'customXml'], true)) {
            return $this->parseContainerChildren($element, $xpath);
        }

        return [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parseContainerChildren(DOMElement $container, DOMXPath $xpath): array
    {
        $blocks = [];
        foreach ($container->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $blocks = array_merge($blocks, $this->parseBlockElement($child, $xpath));
            }
        }
        return $blocks;
    }

    private function reset(?string $extractDir): void
    {
        $this->extractDir = $extractDir !== null ? rtrim($extractDir, "/\\") : null;
        if ($this->extractDir !== null && !is_dir($this->extractDir)) {
            @mkdir($this->extractDir, 0755, true);
        }
        $this->rels = [];
        $this->numbering = [];
        $this->counters = [];
        $this->extracted = [];
        $this->imageWarnings = [];
    }

    /**
     * Pecah paragraf yang memakai Shift+Enter (<w:br>) menjadi beberapa baris
     * agar deteksi nomor soal/opsi tetap bekerja.
     *
     * @param array<string, mixed> $block
     * @return array<int, array<string, mixed>>
     */
    private function splitOnBreaks(array $block): array
    {
        $inner = (string)($block['inner'] ?? '');
        if ($inner === '' || !str_contains($inner, '<br>')) {
            return [$block];
        }

        $parts = explode('<br>', $inner);
        if (count($parts) <= 1) {
            return [$block];
        }

        $result = [];
        foreach ($parts as $index => $part) {
            $plain = HtmlSanitizer::toPlainText($part);
            if ($plain === '' && $index > 0) {
                continue;
            }
            $line = $block;
            $line['inner'] = $part;
            $line['html'] = $this->wrapParagraph($part, (bool)($block['rtl'] ?? false), (string)($block['align'] ?? ''));
            $line['plain'] = $plain;
            $line['label'] = $index === 0 ? (string)($block['label'] ?? '') : '';
            $result[] = $line;
        }

        return $result;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseParagraph(DOMElement $paragraph, DOMXPath $xpath): ?array
    {
        $pPr = $this->firstChild($paragraph, 'pPr');
        $rtl = $pPr !== null && $this->firstChild($pPr, 'bidi') !== null;
        $align = '';
        $numPr = $pPr !== null ? $this->firstChild($pPr, 'numPr') : null;
        $label = '';

        if ($numPr !== null) {
            $numId = (int)$this->childValue($numPr, 'numId', '0');
            $ilvl = (int)$this->childValue($numPr, 'ilvl', '0');
            $label = $this->nextNumberLabel($numId, $ilvl);
        }
        if ($pPr !== null) {
            $jc = $this->firstChild($pPr, 'jc');
            if ($jc !== null) {
                $align = strtolower($jc->getAttributeNS(self::NS_W, 'val') ?: $jc->getAttribute('w:val'));
            }
        }

        $images = [];
        $inner = $this->inlineHtml($paragraph, $xpath, $images);
        $plain = HtmlSanitizer::toPlainText($inner);
        if (!$rtl && preg_match('/\p{Arabic}/u', $plain) === 1) {
            $rtl = true;
        }

        if ($plain === '' && $images === [] && $label === '') {
            return null;
        }

        return [
            'kind' => 'p',
            'html' => $this->wrapParagraph($inner, $rtl, $align),
            'inner' => $inner,
            'plain' => $plain,
            'label' => $label,
            'rtl' => $rtl,
            'align' => $align,
            'images' => $images,
            'cells' => null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function parseTable(DOMElement $table, DOMXPath $xpath): ?array
    {
        $rows = [];
        $allImages = [];
        $rowHtml = [];

        $trs = $xpath->query('./w:tr', $table);
        if ($trs === false) {
            return null;
        }

        foreach ($trs as $tr) {
            if (!$tr instanceof DOMElement) {
                continue;
            }
            $trPr = $this->firstChild($tr, 'trPr');
            $isHeaderRow = $trPr !== null && $this->firstChild($trPr, 'tblHeader') !== null;
            $cellTag = $isHeaderRow ? 'th' : 'td';

            $cells = [];
            $cellsHtml = [];
            $tcs = $xpath->query('./w:tc', $tr);
            if ($tcs === false) {
                continue;
            }
            foreach ($tcs as $tc) {
                if (!$tc instanceof DOMElement) {
                    continue;
                }
                $tcPr = $this->firstChild($tc, 'tcPr');
                $colspan = 1;
                if ($tcPr !== null) {
                    $gridSpan = $this->firstChild($tcPr, 'gridSpan');
                    if ($gridSpan !== null) {
                        $colspan = max(1, (int)($gridSpan->getAttributeNS(self::NS_W, 'val') ?: $gridSpan->getAttribute('w:val') ?: 1));
                    }
                }

                $cellImages = [];
                $paragraphHtml = [];
                $plainParts = [];
                foreach ($tc->childNodes as $child) {
                    if (!$child instanceof DOMElement) {
                        continue;
                    }
                    if ($child->localName === 'p') {
                        $pPr = $this->firstChild($child, 'pPr');
                        $cellRtl = $pPr !== null && $this->firstChild($pPr, 'bidi') !== null;
                        $cellAlign = '';
                        if ($pPr !== null) {
                            $jc = $this->firstChild($pPr, 'jc');
                            if ($jc !== null) {
                                $cellAlign = strtolower($jc->getAttributeNS(self::NS_W, 'val') ?: $jc->getAttribute('w:val'));
                            }
                        }
                        $images = [];
                        $inner = $this->inlineHtml($child, $xpath, $images);
                        $cellPlain = HtmlSanitizer::toPlainText($inner);
                        if (!$cellRtl && preg_match('/\p{Arabic}/u', $cellPlain) === 1) {
                            $cellRtl = true;
                        }
                        if ($inner !== '') {
                            $paragraphHtml[] = $this->wrapParagraph($inner, $cellRtl, $cellAlign);
                            $plainParts[] = $cellPlain;
                        }
                        $cellImages = array_merge($cellImages, $images);
                    } elseif ($child->localName === 'tbl') {
                        $nested = $this->parseTable($child, $xpath);
                        if ($nested !== null) {
                            $paragraphHtml[] = (string)$nested['html'];
                            $plainParts[] = (string)$nested['plain'];
                            $cellImages = array_merge($cellImages, (array)$nested['images']);
                        }
                    }
                }
                $cells[] = [
                    'html' => implode('', $paragraphHtml),
                    'plain' => trim(implode("\n", $plainParts)),
                ];
                $spanAttr = $colspan > 1 ? ' colspan="' . $colspan . '"' : '';
                $cellsHtml[] = '<' . $cellTag . $spanAttr . '>' . implode('', $paragraphHtml) . '</' . $cellTag . '>';
                $allImages = array_merge($allImages, $cellImages);
            }
            if ($cellsHtml !== []) {
                $rows[] = $cells;
                $rowHtml[] = '<tr>' . implode('', $cellsHtml) . '</tr>';
            }
        }

        if ($rows === []) {
            return null;
        }

        $plainRows = [];
        foreach ($rows as $row) {
            $plainRows[] = implode(' | ', array_map(static fn(array $cell): string => (string)$cell['plain'], $row));
        }

        $html = '<table class="q-table"><tbody>' . implode('', $rowHtml) . '</tbody></table>';

        return [
            'kind' => 'table',
            'html' => $html,
            'inner' => $html,
            'plain' => implode("\n", $plainRows),
            'label' => '',
            'rtl' => false,
            'align' => '',
            'images' => $allImages,
            'cells' => $rows,
        ];
    }

    private function wrapParagraph(string $inner, bool $rtl, string $align): string
    {
        $attrs = '';
        if ($rtl) {
            $attrs .= ' dir="rtl"';
        }
        $align = strtolower($align);
        if (in_array($align, ['center', 'right', 'both'], true)) {
            $attrs .= ' class="ta-' . ($align === 'both' ? 'justify' : $align) . '"';
        }
        return '<p' . $attrs . '>' . $inner . '</p>';
    }

    /**
     * @param array<int, string> $images
     */
    private function inlineHtml(DOMNode $node, DOMXPath $xpath, array &$images): string
    {
        $html = '';
        foreach ($node->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }

            $name = $child->localName;
            if ($name === 'r') {
                $html .= $this->runHtml($child, $xpath, $images);
            } elseif (in_array($name, ['hyperlink', 'ins', 'smartTag', 'sdt', 'sdtContent', 'customXml', 'fldSimple'], true)) {
                $html .= $this->inlineHtml($child, $xpath, $images);
            } elseif ($name === 'oMath' || $name === 'oMathPara') {
                $isBlock = $name === 'oMathPara';
                $math = OmmlToHtml::convert($child);
                $html .= $isBlock ? '<span class="m-math m-math-block">' . $math . '</span>' : '<span class="m-math">' . $math . '</span>';
            } elseif ($name === 'AlternateContent') {
                $choice = $this->firstChild($child, 'Choice');
                $choiceImages = [];
                $choiceHtml = $choice !== null ? $this->inlineHtml($choice, $xpath, $choiceImages) : '';
                if ($choiceHtml !== '' || $choiceImages !== []) {
                    $html .= $choiceHtml;
                    $images = array_values(array_unique(array_merge($images, $choiceImages)));
                } else {
                    $fallback = $this->firstChild($child, 'Fallback');
                    if ($fallback !== null) {
                        $fallbackImages = [];
                        $html .= $this->inlineHtml($fallback, $xpath, $fallbackImages);
                        $images = array_values(array_unique(array_merge($images, $fallbackImages)));
                    }
                }
            } elseif ($name === 'del' || $name === 'instrText') {
                continue;
            } elseif ($name === 'bookmarkStart' || $name === 'bookmarkEnd' || $name === 'proofErr') {
                continue;
            }
        }
        return $html;
    }

    /**
     * @param array<int, string> $images
     */
    private function runHtml(DOMElement $run, DOMXPath $xpath, array &$images): string
    {
        $rPr = $this->firstChild($run, 'rPr');
        $bold = $rPr !== null && $this->firstChild($rPr, 'b') !== null;
        $italic = $rPr !== null && $this->firstChild($rPr, 'i') !== null;
        $underline = $rPr !== null && $this->firstChild($rPr, 'u') !== null;
        $strike = $rPr !== null && ($this->firstChild($rPr, 'strike') !== null || $this->firstChild($rPr, 'dstrike') !== null);
        $vertAlign = '';
        if ($rPr !== null) {
            $va = $this->firstChild($rPr, 'vertAlign');
            if ($va !== null) {
                $vertAlign = strtolower($va->getAttributeNS(self::NS_W, 'val') ?: '');
            }
        }

        $html = '';
        foreach ($run->childNodes as $child) {
            if (!$child instanceof DOMElement) {
                continue;
            }
            $name = $child->localName;
            if ($name === 't') {
                $html .= nl2br(htmlspecialchars($child->textContent, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false);
            } elseif ($name === 'tab') {
                $html .= '&nbsp;&nbsp;&nbsp;&nbsp;';
            } elseif ($name === 'br' || $name === 'cr') {
                $html .= '<br>';
            } elseif ($name === 'sym') {
                $char = $child->getAttributeNS(self::NS_W, 'char');
                if ($char !== '') {
                    $code = hexdec($char);
                    $html .= htmlspecialchars(mb_chr($code, 'UTF-8'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                }
            } elseif ($name === 'drawing' || $name === 'pict' || $name === 'object') {
                $images = array_values(array_unique(array_merge($images, $this->extractImages($child))));
            } elseif ($name === 'oMath' || $name === 'oMathPara') {
                $html .= '<span class="m-math">' . OmmlToHtml::convert($child) . '</span>';
            }
        }

        if ($html === '') {
            return '';
        }

        if ($vertAlign === 'superscript') {
            $html = '<sup>' . $html . '</sup>';
        } elseif ($vertAlign === 'subscript') {
            $html = '<sub>' . $html . '</sub>';
        }
        if ($strike) {
            $html = '<s>' . $html . '</s>';
        }
        if ($underline) {
            $html = '<u>' . $html . '</u>';
        }
        if ($italic) {
            $html = '<em>' . $html . '</em>';
        }
        if ($bold) {
            $html = '<strong>' . $html . '</strong>';
        }

        return $html;
    }

    /**
     * @return array<int, string>
     */
    private function extractImages(DOMElement $element): array
    {
        if ($this->zip === null) {
            return [];
        }

        $rIds = [];
        $blips = $element->getElementsByTagNameNS('http://schemas.openxmlformats.org/drawingml/2006/main', 'blip');
        foreach ($blips as $blip) {
            if ($blip instanceof DOMElement) {
                $rId = $blip->getAttributeNS(self::NS_R, 'embed');
                if ($rId !== '') {
                    $rIds[] = $rId;
                }
            }
        }
        $imageData = $element->getElementsByTagNameNS('urn:schemas-microsoft-com:vml', 'imagedata');
        foreach ($imageData as $img) {
            if ($img instanceof DOMElement) {
                $rId = $img->getAttributeNS(self::NS_R, 'id');
                if ($rId !== '') {
                    $rIds[] = $rId;
                }
            }
        }

        $result = [];
        foreach (array_unique($rIds) as $rId) {
            $entry = $this->rels[$rId] ?? '';
            if ($entry === '' || !str_starts_with($entry, 'word/media/')) {
                continue;
            }
            if (isset($this->extracted[$rId])) {
                $result[] = $this->extracted[$rId];
                continue;
            }

            $data = $this->zip->getFromName($entry);
            if ($data === false || $data === '') {
                continue;
            }

            $ext = strtolower((string)pathinfo($entry, PATHINFO_EXTENSION));
            if (!in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp'], true)) {
                // EMF/WMF/SVG tidak didukung oleh penampil gambar soal.
                $this->imageWarnings[] = 'Format gambar "' . basename($entry) . '" (' . strtoupper($ext) . ') belum didukung; simpan sebagai PNG/JPG lalu unggah manual jika diperlukan.';
                continue;
            }

            $filename = 'w_' . bin2hex(random_bytes(12)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);

            if ($this->extractDir !== null) {
                $target = $this->extractDir . DIRECTORY_SEPARATOR . $filename;
                if (file_put_contents($target, $data) === false) {
                    continue;
                }
            } else {
                continue;
            }

            $this->extracted[$rId] = $filename;
            $result[] = $filename;
        }

        return $result;
    }

    /**
     * @return array<string, string>
     */
    private function readRelationships(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('word/_rels/document.xml.rels');
        if ($xml === false) {
            return [];
        }

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $ok = $doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$ok) {
            return [];
        }

        $result = [];
        foreach ($doc->getElementsByTagNameNS('http://schemas.openxmlformats.org/package/2006/relationships', 'Relationship') as $rel) {
            if (!$rel instanceof DOMElement) {
                continue;
            }
            $id = $rel->getAttribute('Id');
            $target = $rel->getAttribute('Target');
            $mode = strtolower($rel->getAttribute('TargetMode'));
            if ($id === '' || $target === '' || $mode === 'external') {
                continue;
            }
            $target = str_replace('\\', '/', $target);
            if (str_starts_with($target, '/')) {
                $target = ltrim($target, '/');
            } else {
                $target = 'word/' . ltrim($target, './');
            }
            $result[$id] = $this->normalizeZipPath($target);
        }

        return $result;
    }

    private function normalizeZipPath(string $path): string
    {
        $parts = [];
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                array_pop($parts);
                continue;
            }
            $parts[] = $part;
        }
        return implode('/', $parts);
    }

    /**
     * @return array<int, array{abstract:int, levels:array<int, array{start:int, format:string, text:string}>}>
     */
    private function readNumbering(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('word/numbering.xml');
        if ($xml === false) {
            return [];
        }

        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $ok = $doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$ok) {
            return [];
        }

        $abstracts = [];
        foreach ($doc->getElementsByTagNameNS(self::NS_W, 'abstractNum') as $abstract) {
            if (!$abstract instanceof DOMElement) {
                continue;
            }
            $abstractId = (int)$abstract->getAttributeNS(self::NS_W, 'abstractNumId');
            $levels = [];
            foreach ($abstract->getElementsByTagNameNS(self::NS_W, 'lvl') as $lvl) {
                if (!$lvl instanceof DOMElement) {
                    continue;
                }
                $ilvl = (int)$lvl->getAttributeNS(self::NS_W, 'ilvl');
                $format = 'decimal';
                $text = '%' . ($ilvl + 1) . '.';
                $start = 1;
                foreach ($lvl->childNodes as $child) {
                    if (!$child instanceof DOMElement) {
                        continue;
                    }
                    if ($child->localName === 'numFmt') {
                        $format = strtolower($child->getAttributeNS(self::NS_W, 'val') ?: $format);
                    } elseif ($child->localName === 'lvlText') {
                        $text = $child->getAttributeNS(self::NS_W, 'val') ?: $text;
                    } elseif ($child->localName === 'start') {
                        $start = (int)($child->getAttributeNS(self::NS_W, 'val') ?: 1);
                    }
                }
                $levels[$ilvl] = ['start' => $start, 'format' => $format, 'text' => $text];
            }
            $abstracts[$abstractId] = $levels;
        }

        $nums = [];
        foreach ($doc->getElementsByTagNameNS(self::NS_W, 'num') as $num) {
            if (!$num instanceof DOMElement) {
                continue;
            }
            $numId = (int)$num->getAttributeNS(self::NS_W, 'numId');
            $abstractId = 0;
            $levels = [];
            foreach ($num->childNodes as $child) {
                if (!$child instanceof DOMElement) {
                    continue;
                }
                if ($child->localName === 'abstractNumId') {
                    $abstractId = (int)($child->getAttributeNS(self::NS_W, 'val') ?: 0);
                } elseif ($child->localName === 'lvlOverride') {
                    $ilvl = (int)$child->getAttributeNS(self::NS_W, 'ilvl');
                    $startOverride = $child->getElementsByTagNameNS(self::NS_W, 'startOverride')->item(0);
                    if ($startOverride instanceof DOMElement) {
                        $levels[$ilvl] = (int)($startOverride->getAttributeNS(self::NS_W, 'val') ?: 1);
                    }
                }
            }
            $levels = $abstracts[$abstractId] ?? [];
            foreach ($num->getElementsByTagNameNS(self::NS_W, 'lvlOverride') as $override) {
                if (!$override instanceof DOMElement) {
                    continue;
                }
                $ilvl = (int)$override->getAttributeNS(self::NS_W, 'ilvl');
                $startOverride = $override->getElementsByTagNameNS(self::NS_W, 'startOverride')->item(0);
                if ($startOverride instanceof DOMElement && isset($levels[$ilvl])) {
                    $levels[$ilvl]['start'] = (int)($startOverride->getAttributeNS(self::NS_W, 'val') ?: 1);
                }
            }
            $nums[$numId] = ['abstract' => $abstractId, 'levels' => $levels];
        }

        return $nums;
    }

    private function nextNumberLabel(int $numId, int $ilvl): string
    {
        if ($numId <= 0) {
            return '';
        }
        $def = $this->numbering[$numId] ?? null;
        if ($def === null) {
            return '';
        }
        $level = $def['levels'][$ilvl] ?? ['start' => 1, 'format' => 'decimal', 'text' => '%' . ($ilvl + 1) . '.'];
        $format = strtolower($level['format']);
        if ($format === 'bullet' || $format === 'none') {
            return $format === 'bullet' ? '•' : '';
        }

        $this->counters[$numId] ??= [];
        $current = $this->counters[$numId][$ilvl] ?? ((int)$level['start'] - 1);
        $current++;
        $this->counters[$numId][$ilvl] = $current;
        foreach (array_keys($this->counters[$numId]) as $lvl) {
            if ($lvl > $ilvl) {
                unset($this->counters[$numId][$lvl]);
            }
        }

        $text = (string)$level['text'];
        for ($i = 0; $i <= $ilvl; $i++) {
            $lvlFormat = $def['levels'][$i]['format'] ?? 'decimal';
            $lvlValue = $this->counters[$numId][$i] ?? ((int)($def['levels'][$i]['start'] ?? 1) - 1);
            if ($lvlValue < 1) {
                $lvlValue = (int)($def['levels'][$i]['start'] ?? 1);
            }
            $replacement = $this->formatNumber($lvlValue, $lvlFormat);
            $text = str_replace('%' . ($i + 1), $replacement, $text);
        }

        $text = trim($text);
        return $text !== '' ? $text . ' ' : '';
    }

    private function formatNumber(int $number, string $format): string
    {
        return match ($format) {
            'upperletter' => $this->letters($number, true),
            'lowerletter' => $this->letters($number, false),
            'upperroman' => $this->roman($number, true),
            'lowerroman' => $this->roman($number, false),
            'decimalzero' => str_pad((string)$number, 2, '0', STR_PAD_LEFT),
            'decimalfullwidth' => (string)$number,
            default => (string)$number,
        };
    }

    private function letters(int $number, bool $upper): string
    {
        $result = '';
        while ($number > 0) {
            $number--;
            $result = chr(65 + ($number % 26)) . $result;
            $number = intdiv($number, 26);
        }
        return $upper ? $result : strtolower($result);
    }

    private function roman(int $number, bool $upper): string
    {
        $map = [
            1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD',
            100 => 'C', 90 => 'XC', 50 => 'L', 40 => 'XL',
            10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I',
        ];
        $result = '';
        foreach ($map as $value => $symbol) {
            while ($number >= $value) {
                $result .= $symbol;
                $number -= $value;
            }
        }
        return $upper ? $result : strtolower($result);
    }

    private function firstChild(DOMElement $parent, string $localName): ?DOMElement
    {
        foreach ($parent->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === $localName) {
                return $child;
            }
        }
        return null;
    }

    private function childValue(DOMElement $parent, string $localName, string $default = ''): string
    {
        $child = $this->firstChild($parent, $localName);
        if ($child === null) {
            return $default;
        }
        $value = $child->getAttributeNS(self::NS_W, 'val');
        return $value !== '' ? $value : $default;
    }
}
