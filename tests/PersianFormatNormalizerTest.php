<?php

declare(strict_types=1);

namespace Dynamatic\Jalali\Tests;

use Dynamatic\Jalali\FormatOptions;
use Dynamatic\Jalali\PersianFormatNormalizer;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PersianFormatNormalizerTest extends TestCase
{
    /**
     * @return list<array{0: string, 1: string}>
     */
    public static function reorderMatrixProvider(): array
    {
        return [
            // Full weekday + month + day + year (preserves d/M, uses Persian comma U+060C)
            ['l, F j, Y', "l\u{060C} j F Y"],
            ['l, F d, Y', "l\u{060C} d F Y"],
            ['l, M j, Y', "l\u{060C} j M Y"],
            ['l, M d, Y', "l\u{060C} d M Y"],
            ['l, F j, Y \a\t g:i', "l\u{060C} j F Y \\a\\t g:i"],

            // Month + day + year (preserves d/M)
            ['F j, Y', 'j F Y'],
            ['F d, Y', 'd F Y'],
            ['M j, Y', 'j M Y'],
            ['M d, Y', 'd M Y'],
            ['F j, Y \a\t g:i', 'j F Y \a\t g:i'],

            // Yearless month + day (never appends Y; j M stays j M)
            ['F j', 'j F'],
            ['F d', 'd F'],
            ['M j', 'j M'],
            ['M d', 'd M'],
            ['j M', 'j M'],
            ['d F', 'd F'],
            ['F j \a\t g:i', 'j F \a\t g:i'],

            // Numeric day/month/year -> Y{sep}m{sep}d
            ['d/m/Y', 'Y/m/d'],
            ['m/d/Y', 'Y/m/d'],
            ['d-m-Y', 'Y-m-d'],
            ['m-d-Y', 'Y-m-d'],
            ['d.m.Y', 'Y.m.d'],
            ['m.d.Y', 'Y.m.d'],
            ['m/d/Y H:i:s', 'Y/m/d H:i:s'],

            // Numeric non-padded j/n/Y & n/j/Y -> Y{sep}n{sep}j
            ['j/n/Y', 'Y/n/j'],
            ['n/j/Y', 'Y/n/j'],
            ['j-n-Y', 'Y-n-j'],
            ['n-j-Y', 'Y-n-j'],
            ['j.n.Y', 'Y.n.j'],
            ['n.j.Y', 'Y.n.j'],

            // Month/year -> Y{sep}m
            ['m/Y', 'Y/m'],
            ['m-Y', 'Y-m'],
            ['m.Y', 'Y.m'],

            // Ordinal S stripping (unescaped only)
            ['F jS, Y', 'j F Y'],
            ['l, F jS, Y', "l\u{060C} j F Y"],
            ['F j S Y', 'j F Y'],
            ['F j\S, Y', 'F j\S, Y'],

            // Escape parity and multibyte UTF-8 escapes
            ['\\\\a', '\\\\a'],
            ['\\\\\\a', '\\\\\\a'],
            ['\\س\\ا\\ع\\ت g:i', '\\س\\ا\\ع\\ت g:i'],
            ['F j, Y \\س\\ا\\ع\\ت H:i', 'j F Y \\س\\ا\\ع\\ت H:i'],

            // Empty string
            ['', ''],
        ];
    }

    #[DataProvider('reorderMatrixProvider')]
    public function testNormalizeReorderMatrix(string $input, string $expected): void
    {
        self::assertSame($expected, PersianFormatNormalizer::normalize($input));
    }

    /**
     * @return list<array{0: string}>
     */
    public static function passthroughFormatsProvider(): array
    {
        return [
            ['c'],
            ['r'],
            ['U'],
            ['Y-m-d'],
            [DATE_W3C],
            [DATE_ATOM],
            [DATE_RFC3339],
            [DATE_RFC3339_EXTENDED],
            [DATE_RSS],
            [DATE_RFC2822],
            ['Y-m-d\TH:i:s.uP'],
        ];
    }

    #[DataProvider('passthroughFormatsProvider')]
    public function testMachineAndIsoFormatsPassThroughUntouched(string $format): void
    {
        self::assertSame($format, PersianFormatNormalizer::normalize($format));
    }

    public function testInvalidUtf8ThrowsInvalidArgumentException(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PersianFormatNormalizer::normalize("\xFF\xFE");
    }

    public function testFormatOptionsDefaultsAndLocaleValidation(): void
    {
        $defaults = new FormatOptions();
        self::assertSame('fa', $defaults->locale);
        self::assertFalse($defaults->persianDigits);
        self::assertFalse($defaults->normalizeOrder);
        self::assertFalse($defaults->kurdishOffset);

        $this->expectException(InvalidArgumentException::class);
        new FormatOptions(locale: 'fr');
    }
}
