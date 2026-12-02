<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\SubjectLabel;
use PHPUnit\Framework\TestCase;

final class SubjectLabelTest extends TestCase
{
    public function testCodeThatOnlyRepeatsNameIsNotShownTwice(): void
    {
        $this->assertSame('Bahasa Sunda', SubjectLabel::of('BAHASA-SUNDA', 'Bahasa Sunda'));
        $this->assertSame('PJOK', SubjectLabel::of('PJOK', 'PJOK'));
    }

    public function testInformativeCodeIsKeptAsPrefix(): void
    {
        $this->assertSame('MTK-10 - Matematika', SubjectLabel::of('MTK-10', 'Matematika'));
        $this->assertFalse(SubjectLabel::differs('BAHASA-SUNDA', 'Bahasa Sunda'));
        $this->assertTrue(SubjectLabel::differs('MTK-10', 'Matematika'));
    }

    public function testBlankSideFallsBackToTheAvailableLabel(): void
    {
        $this->assertSame('Bahasa Sunda', SubjectLabel::of('', 'Bahasa Sunda'));
        $this->assertSame('MTK-10', SubjectLabel::of('MTK-10', ''));
        $this->assertSame('', SubjectLabel::of('', ''));
        $this->assertFalse(SubjectLabel::differs('MTK-10', ''));
    }

    public function testUniqueSkipsBlankAndRepeatedLabels(): void
    {
        $this->assertSame(
            ['XII', 'IPA'],
            SubjectLabel::unique(['', 'Bahasa Sunda', 'XII', 'bahasa-sunda', 'IPA', 'XII '], ['Bahasa Sunda'])
        );
    }
}
