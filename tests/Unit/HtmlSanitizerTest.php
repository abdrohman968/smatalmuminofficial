<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\HtmlSanitizer;

final class HtmlSanitizerTest extends TestCase
{
    public function testRemovesDangerousMarkupAndAttributes(): void
    {
        $dirty = '<p onclick="alert(1)">Halo <strong style="color:red">dunia</strong></p>'
            . '<script>alert("xss")</script>'
            . '<img src=x onerror=alert(1)>';

        $clean = HtmlSanitizer::sanitize($dirty);

        $this->assertStringContainsString('<p>Halo <strong>dunia</strong></p>', $clean);
        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('<img', $clean);
        $this->assertStringNotContainsString('style=', $clean);
    }

    public function testKeepsAllowedFormattingTags(): void
    {
        $html = '<p>Baris <em>miring</em>, <strong>tebal</strong>, H<sub>2</sub>O, x<sup>2</sup>.</p>'
            . '<ul><li>Satu</li><li>Dua</li></ul>';

        $clean = HtmlSanitizer::sanitize($html);

        $this->assertStringContainsString('<em>miring</em>', $clean);
        $this->assertStringContainsString('<strong>tebal</strong>', $clean);
        $this->assertStringContainsString('<sub>2</sub>', $clean);
        $this->assertStringContainsString('<sup>2</sup>', $clean);
        $this->assertStringContainsString('<ul><li>Satu</li><li>Dua</li></ul>', $clean);
    }

    public function testConvertsPlainTextToSafeParagraphs(): void
    {
        $html = HtmlSanitizer::toHtml("Baris satu\nlanjutan\n\nParagraf dua & aman");

        $this->assertStringContainsString('<p>', $html);
        $this->assertStringContainsString('&amp;', $html);
        $this->assertStringContainsString('<br>', $html);
    }

    public function testPlainTextAutoFormatsMathChemistryAndArabic(): void
    {
        $html = HtmlSanitizer::toHtml("Hitung 1/2 + x^2 dari H2O.\n\nمرحبا بالعالم");

        $this->assertStringContainsString('class="m-frac"', $html);
        $this->assertStringContainsString('data-plain="1/2"', $html);
        $this->assertStringContainsString('<sup>2</sup>', $html);
        $this->assertStringContainsString('data-plain="x^2"', $html);
        $this->assertStringContainsString('H<sub>2</sub>O', $html);
        $this->assertStringContainsString('data-plain="H2O"', $html);
        $this->assertStringContainsString('<p dir="auto">مرحبا بالعالم', $html);

        $escaped = HtmlSanitizer::fromPlainText('<script>alert(1)</script>');
        $this->assertStringNotContainsString('<script>', $escaped);
        $this->assertStringContainsString('&lt;script&gt;', $escaped);
    }

    public function testToPlainTextAndIsEmpty(): void
    {
        $this->assertSame('Halo dunia', HtmlSanitizer::toPlainText('<p>Halo <strong>dunia</strong></p>'));
        $this->assertSame(
            'Hitung 1/2 + x^2 dari H2O.',
            HtmlSanitizer::toPlainText('Hitung '
                . '<span class="m-math" data-plain="1/2"><span class="m-num">1</span><span class="m-den">2</span></span>'
                . ' + <span class="m-math m-script" data-plain="x^2">x<sup>2</sup></span> dari '
                . '<span class="m-math" data-plain="H2O">H<sub>2</sub>O</span>.')
        );
        $this->assertTrue(HtmlSanitizer::isEmpty('<p><br></p>'));
        $this->assertTrue(HtmlSanitizer::isEmpty('   '));
        $this->assertFalse(HtmlSanitizer::isEmpty('<p>Ada isi</p>'));
    }

    public function testKeepsMathTablesAndRtlButDropsUnsafeClasses(): void
    {
        $html = '<p dir="rtl" class="ta-center evil">مرحبا '
            . '<span class="m-math m-frac bad"><span class="m-num">1</span></span></p>'
            . '<table class="q-table" onclick="x"><tr><td colspan="2">A</td></tr></table>';

        $clean = HtmlSanitizer::sanitize($html);

        $this->assertStringContainsString('dir="rtl"', $clean);
        $this->assertStringContainsString('class="ta-center"', $clean);
        $this->assertStringContainsString('class="m-math m-frac"', $clean);
        $this->assertStringContainsString('<table class="q-table">', $clean);
        $this->assertStringContainsString('colspan="2"', $clean);
        $this->assertStringNotContainsString('evil', $clean);
        $this->assertStringNotContainsString('bad', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
    }
}
