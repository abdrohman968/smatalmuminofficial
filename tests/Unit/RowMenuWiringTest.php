<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class RowMenuWiringTest extends TestCase
{
    private function appJs(): string
    {
        return (string)file_get_contents(dirname(__DIR__, 2) . '/public/assets/js/app.js');
    }

    public function testActionDispatcherHasToggleRowMenuHandler(): void
    {
        $js = $this->appJs();

        $this->assertStringContainsString("window['onAction_' + action]", $js);
        $this->assertStringContainsString('window.onAction_toggleRowMenu = function', $js);
    }

    public function testEveryRowMenuTriggerSitsInsideMenuWrapWithPopup(): void
    {
        $base = dirname(__DIR__, 2);
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base . '/app/Views'));
        $checked = 0;

        foreach ($files as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $html = (string)file_get_contents($file->getPathname());
            if (!str_contains($html, 'data-action="toggleRowMenu"')) {
                continue;
            }
            $checked++;
            $this->assertStringContainsString('class="menu-wrap"', $html, $file->getFilename());
            $this->assertStringContainsString('class="menu-pop"', $html, $file->getFilename());
        }

        $this->assertGreaterThan(0, $checked, 'Tidak ada tombol menu titik tiga yang ditemukan.');
    }
}
