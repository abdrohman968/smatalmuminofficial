<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AdminTransitionAnimationTest extends TestCase
{
    private function css(): string
    {
        return (string)file_get_contents(dirname(__DIR__, 2) . '/public/assets/css/app.css');
    }

    public function testContentFadeIsShortAndDoesNotMoveLayout(): void
    {
        $css = $this->css();

        $this->assertMatchesRegularExpression(
            '/@supports\s+not\s*\(\s*view-transition-name:\s*none\s*\)\s*\{\s*\.content\s*\{\s*animation:\s*smoothContentFade\s+160ms\s+ease-out\s+both\s*;/s',
            $css
        );
        $this->assertMatchesRegularExpression(
            '/@keyframes\s+smoothContentFade\s*\{\s*from\s*\{\s*opacity:\s*0;\s*\}\s*to\s*\{\s*opacity:\s*1;\s*\}\s*\}/s',
            $css
        );
        $this->assertStringNotContainsString('translateY(2px)', $css);
    }

    public function testLayoutsEnableCrossDocumentViewTransitions(): void
    {
        $base = dirname(__DIR__, 2);
        foreach (['app/Views/layouts/admin.php', 'app/Views/layouts/student.php', 'app/Views/layouts/public.php', 'app/Views/auth/_shell.php'] as $file) {
            $source = (string)file_get_contents($base . '/' . $file);
            $this->assertStringContainsString('@view-transition', $source, $file);
            $this->assertStringContainsString('navigation: auto', $source, $file);
        }
    }

    public function testReducedMotionDisablesContentFade(): void
    {
        $css = $this->css();

        $this->assertMatchesRegularExpression(
            '/@media\s*\(prefers-reduced-motion:\s*reduce\)\s*\{\s*\.content\s*\{\s*animation:\s*none;\s*\}\s*\}/s',
            $css
        );
    }

    public function testNavigationUsesThinProgressBarInsteadOfBlockingOverlay(): void
    {
        $base = dirname(__DIR__, 2);
        $js = (string)file_get_contents($base . '/public/assets/js/app.js');
        $css = $this->css();

        $this->assertStringContainsString("id = 'app-progress'", $js);
        $this->assertStringContainsString('startProgress', $js);
        $this->assertStringNotContainsString('app-filter-loading', $js);
        $this->assertStringContainsString('.app-progress', $css);
        $this->assertStringContainsString('.app-progress.is-active', $css);
    }

    public function testLayoutsShipSpeculationRulesForInstantNavigation(): void
    {
        $base = dirname(__DIR__, 2);
        foreach (['app/Views/layouts/admin.php', 'app/Views/layouts/student.php', 'app/Views/layouts/public.php'] as $file) {
            $source = (string)file_get_contents($base . '/' . $file);
            $this->assertStringContainsString('type="speculationrules"', $source, $file);
            $this->assertStringContainsString('eagerness', $source, $file);
            $this->assertStringContainsString('data-no-', $source, $file);
        }
    }

    public function testAuthenticatedLayoutsRevalidateHistoryRestores(): void
    {
        $base = dirname(__DIR__, 2);
        foreach (['app/Views/layouts/admin.php', 'app/Views/layouts/student.php'] as $file) {
            $source = (string)file_get_contents($base . '/' . $file);
            $this->assertStringContainsString("addEventListener('pageshow'", $source, $file);
            $this->assertStringContainsString("nav.type === 'back_forward'", $source, $file);
            $this->assertStringContainsString('window.location.reload()', $source, $file);
        }

        $public = (string)file_get_contents($base . '/app/Views/layouts/public.php');
        $this->assertStringNotContainsString('back_forward', $public);
    }

    public function testHtmlResponsesAllowPrivatePrefetchCaching(): void
    {
        $source = (string)file_get_contents(dirname(__DIR__, 2) . '/public/index.php');

        $this->assertStringContainsString("header('Cache-Control: no-cache, private')", $source);
        $this->assertStringContainsString("header_remove('Expires')", $source);
        $this->assertStringContainsString("header_remove('Pragma')", $source);
    }

    public function testSelectionBarFloatsAtBottomCenter(): void
    {
        $css = $this->css();

        $this->assertMatchesRegularExpression(
            '/\.bulk-bar\.bulk-bar--floating\s*\{[^}]*position:\s*fixed;[^}]*bottom:\s*20px;[^}]*left:\s*50%;[^}]*transform:\s*translateX\(-50%\);/s',
            $css
        );
        $this->assertMatchesRegularExpression(
            '/@media\s*\(max-width:\s*640px\)\s*\{.*?\.bulk-bar\.bulk-bar--floating\s*\{[^}]*left:\s*16px;[^}]*right:\s*16px;/s',
            $css
        );
    }

    public function testLayoutsUseCurrentCssCacheBuster(): void
    {
        $base = dirname(__DIR__, 2);
        foreach (['app/Views/layouts/admin.php', 'app/Views/layouts/student.php'] as $file) {
            $source = (string)file_get_contents($base . '/' . $file);
            $this->assertMatchesRegularExpression('/app\.css\?v=20\d{6}[a-z]/', $source, $file);
            $this->assertMatchesRegularExpression('/app\.js\?v=20\d{6}[a-z]/', $source, $file);
            $this->assertStringNotContainsString('app.css?v=20261210b', $source, $file);
            $this->assertStringNotContainsString('app.js?v=20261210b', $source, $file);
            $this->assertStringNotContainsString('app.css?v=20261210a', $source, $file);
            $this->assertStringNotContainsString('app.js?v=20261210a', $source, $file);
            $this->assertStringNotContainsString('app.css?v=20261205a', $source, $file);
            $this->assertStringNotContainsString('app.css?v=20261205b', $source, $file);
            $this->assertStringNotContainsString('app.js?v=20261205a', $source, $file);
            $this->assertStringNotContainsString('app.js?v=20261205b', $source, $file);
            $this->assertStringNotContainsString('app.css?v=20261202a', $source, $file);
            $this->assertStringNotContainsString('app.css?v=20261202b', $source, $file);
            $this->assertStringNotContainsString('app.css?v=20261129i', $source, $file);
            $this->assertStringNotContainsString('app.css?v=20261129j', $source, $file);
            $this->assertStringNotContainsString('app.css?v=20261130a', $source, $file);
            $this->assertStringNotContainsString('app.css?v=20261130b', $source, $file);
            $this->assertStringNotContainsString('app.css?v=20261130c', $source, $file);
            $this->assertStringNotContainsString('app.css?v=20261201a', $source, $file);
            $this->assertStringNotContainsString('app.css?v=20261201b', $source, $file);
            $this->assertStringNotContainsString('app.css?v=20261201c', $source, $file);
        }
    }
}
