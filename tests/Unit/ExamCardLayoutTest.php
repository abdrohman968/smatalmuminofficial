<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ExamCardLayoutTest extends TestCase
{
    private function css(): string
    {
        return (string)file_get_contents(dirname(__DIR__, 2) . '/public/assets/css/app.css');
    }

    public function testExamCardsUseTheBankSoalThreeColumnGrid(): void
    {
        $css = $this->css();

        $this->assertMatchesRegularExpression(
            '/\.exam-cards\s*\{[^}]*grid-template-columns:\s*repeat\(3,\s*minmax\(0,\s*1fr\)\);[^}]*gap:\s*14px;[^}]*margin-bottom:\s*18px;/s',
            $css
        );
        $this->assertDoesNotMatchRegularExpression(
            '/@media\s*\(max-width:\s*1200px\)\s*\{[^}]*\.exam-cards/s',
            $css
        );
        $this->assertMatchesRegularExpression(
            '/@media\s*\(max-width:\s*900px\)\s*\{\s*\.exam-cards\s*\{\s*grid-template-columns:\s*repeat\(2,\s*minmax\(0,\s*1fr\)\);\s*\}\s*\}/s',
            $css
        );
        $this->assertMatchesRegularExpression(
            '/@media\s*\(max-width:\s*640px\)\s*\{\s*\.exam-cards\s*\{\s*grid-template-columns:\s*minmax\(0,\s*1fr\);\s*\}\s*\}/s',
            $css
        );
    }

    public function testExamCardHeightMatchesBankSoalCard(): void
    {
        $css = $this->css();

        preg_match('/\.subject-card\s*\{[^}]*min-height:\s*([^;]+);/s', $css, $subjectMatch);
        preg_match('/\.exam-card\s*\{[^}]*min-height:\s*([^;]+);/s', $css, $examMatch);

        $this->assertNotSame([], $subjectMatch, 'Bank Soal card height is missing.');
        $this->assertNotSame([], $examMatch, 'Exam card height is missing.');
        $this->assertSame($subjectMatch[1], $examMatch[1]);
        $this->assertMatchesRegularExpression(
            '/@media\s*\(max-width:\s*900px\)\s*\{\s*\.exam-card\s*\{\s*min-height:\s*0;\s*\}\s*\}/s',
            $css
        );
    }

    public function testExamCardBodySpreadsRowsLikeBankSoalCard(): void
    {
        $css = $this->css();

        $this->assertMatchesRegularExpression(
            '/\.exam-card-body\s*\{[^}]*justify-content:\s*space-evenly;[^}]*padding:\s*4px 14px;/s',
            $css
        );
    }
}
