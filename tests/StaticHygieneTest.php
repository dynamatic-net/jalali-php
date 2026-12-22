<?php

declare(strict_types=1);

namespace Dynamatic\Jalali\Tests;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final class StaticHygieneTest extends TestCase
{
    public function testAllSourceFilesSatisfyHygieneRules(): void
    {
        $srcDir = dirname(__DIR__) . '/src';
        self::assertDirectoryExists($srcDir);

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($srcDir));
        $checked = 0;

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $path = $file->getPathname();
            $contents = file_get_contents($path);
            self::assertIsString($contents, "Failed to read {$path}");

            self::assertStringContainsString(
                'declare(strict_types=1);',
                $contents,
                "{$path} must declare strict_types=1.",
            );

            $wpPattern = '/\b(?:ABSPATH|wp_[a-z0-9_]*|add_action|add_filter)\b/i';
            self::assertSame(
                0,
                preg_match($wpPattern, $contents),
                "{$path} must not contain WordPress symbols.",
            );

            $mbPattern = '/\bmb_[a-z0-9_]*\s*\(/i';
            self::assertSame(
                0,
                preg_match($mbPattern, $contents),
                "{$path} must not call ext-mbstring functions.",
            );

            $checked++;
        }

        self::assertGreaterThan(0, $checked, 'Expected at least one PHP file in src/.');
    }
}
