<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Quran;
use PHPUnit\Framework\TestCase;

final class QuranTest extends TestCase
{
    public function testReferenceHasAllOneHundredFourteenSurahs(): void
    {
        $surahs = Quran::surahs();

        $this->assertCount(114, $surahs);
        $this->assertSame(1, $surahs[0]['number']);
        $this->assertSame(114, $surahs[113]['number']);
        $this->assertSame('Al-Fatihah', Quran::surah(1)['name'] ?? null);
        $this->assertSame('An-Nas', Quran::surah(114)['name'] ?? null);
    }

    public function testSurahLookupReturnsNullForUnknownSurah(): void
    {
        $this->assertNull(Quran::surah(0));
        $this->assertNull(Quran::surah(115));
    }

    public function testPositionValidationRespectsAyahCount(): void
    {
        $this->assertTrue(Quran::isValidPosition(1, 1));
        $this->assertTrue(Quran::isValidPosition(1, 7));
        $this->assertFalse(Quran::isValidPosition(1, 8));
        $this->assertFalse(Quran::isValidPosition(1, 0));
        $this->assertFalse(Quran::isValidPosition(2, 287));
        $this->assertTrue(Quran::isValidPosition(2, 286));
    }

    public function testJuzIsDerivedFromSurahAndAyahBoundaries(): void
    {
        $this->assertSame(1, Quran::juzFor(1, 1));
        $this->assertSame(1, Quran::juzFor(2, 141));
        $this->assertSame(2, Quran::juzFor(2, 142));
        $this->assertSame(2, Quran::juzFor(2, 252));
        $this->assertSame(3, Quran::juzFor(2, 253));
        $this->assertSame(30, Quran::juzFor(78, 1));
        $this->assertSame(30, Quran::juzFor(114, 6));
        $this->assertNull(Quran::juzFor(1, 8));
    }

    public function testEveryJuzStartIsAValidPositionAndAscending(): void
    {
        $starts = Quran::juzStarts();

        $this->assertCount(30, $starts);
        $previous = [0, 0];
        foreach ($starts as $juz => [$surah, $ayah]) {
            $this->assertTrue(Quran::isValidPosition($surah, $ayah), "Juz {$juz} start is invalid");
            $this->assertSame($juz, Quran::juzFor($surah, $ayah), "Juz {$juz} start maps to another juz");
            $this->assertTrue(
                $surah > $previous[0] || ($surah === $previous[0] && $ayah > $previous[1]),
                "Juz {$juz} start is not after the previous juz"
            );
            $previous = [$surah, $ayah];
        }
    }

    public function testPredicateFollowsScoreBands(): void
    {
        $this->assertSame('Mumtaz', Quran::predicate(90.0));
        $this->assertSame('Mumtaz', Quran::predicate(100.0));
        $this->assertSame('Jayyid Jiddan', Quran::predicate(89.99));
        $this->assertSame('Jayyid Jiddan', Quran::predicate(80.0));
        $this->assertSame('Jayyid', Quran::predicate(70.0));
        $this->assertSame('Maqbul', Quran::predicate(60.0));
        $this->assertSame('Rasib', Quran::predicate(59.99));
        $this->assertNull(Quran::predicate(-1.0));
        $this->assertNull(Quran::predicate(100.01));
        $this->assertNull(Quran::predicate(null));
    }
}
