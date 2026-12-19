<?php

declare(strict_types=1);

namespace Dynamatic\Jalali\Tests;

use DateTimeImmutable;
use DateTimeZone;
use Dynamatic\Jalali\FormatOptions;
use Dynamatic\Jalali\FormatTokenizer;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class FormatTokenizerTest extends TestCase
{
    public function testEscapedAsciiAndBackslashParity(): void
    {
        // 1404-01-01 = 2025-03-21 15:05:09 UTC (Friday)
        $dt = new DateTimeImmutable('2025-03-21 15:05:09', new DateTimeZone('UTC'));
        $options = new FormatOptions(locale: 'en');

        self::assertSame(
            'Farvardin 1, 1404 at 3:05',
            FormatTokenizer::format($dt, 1404, 1, 1, 'F j, Y \a\t g:i', $options),
        );
        self::assertSame(
            '\\pm',
            FormatTokenizer::format($dt, 1404, 1, 1, '\\\\a', $options),
        );
        self::assertSame(
            '\\a',
            FormatTokenizer::format($dt, 1404, 1, 1, '\\\\\\a', $options),
        );
        self::assertSame(
            '1404\\',
            FormatTokenizer::format($dt, 1404, 1, 1, 'Y\\', $options),
        );
    }

    public function testMultibyteUtf8Escapes(): void
    {
        $dt = new DateTimeImmutable('2025-03-21 15:05:09', new DateTimeZone('UTC'));
        $options = new FormatOptions(locale: 'fa', persianDigits: true);

        self::assertSame(
            'ساعت ۳:۰۵',
            FormatTokenizer::format($dt, 1404, 1, 1, '\س\ا\ع\ت g:i', $options),
        );
    }

    public function testMalformedUtf8ThrowsInvalidArgumentException(): void
    {
        $dt = new DateTimeImmutable('2025-03-21 15:05:09', new DateTimeZone('UTC'));
        $options = new FormatOptions();

        $this->expectException(InvalidArgumentException::class);
        FormatTokenizer::format($dt, 1404, 1, 1, "\xFF\xFE", $options);
    }

    public function testCoreTokensAndWeekYearBounds(): void
    {
        // 1404-01-01 = 2025-03-21 (Friday: w=5, N=5, Saturday-first weekday=6)
        $dt = new DateTimeImmutable('2025-03-21 09:05:07', new DateTimeZone('UTC'));
        $en = new FormatOptions(locale: 'en');

        self::assertSame('1404', FormatTokenizer::format($dt, 1404, 1, 1, 'Y', $en));
        self::assertSame('04', FormatTokenizer::format($dt, 1404, 1, 1, 'y', $en));
        self::assertSame('01', FormatTokenizer::format($dt, 1404, 1, 1, 'm', $en));
        self::assertSame('1', FormatTokenizer::format($dt, 1404, 1, 1, 'n', $en));
        self::assertSame('01', FormatTokenizer::format($dt, 1404, 1, 1, 'd', $en));
        self::assertSame('1', FormatTokenizer::format($dt, 1404, 1, 1, 'j', $en));
        self::assertSame('31', FormatTokenizer::format($dt, 1404, 1, 1, 't', $en));
        self::assertSame('0', FormatTokenizer::format($dt, 1404, 1, 1, 'L', $en));
        self::assertSame('0', FormatTokenizer::format($dt, 1404, 1, 1, 'z', $en));
        self::assertSame('5', FormatTokenizer::format($dt, 1404, 1, 1, 'w', $en));
        self::assertSame('5', FormatTokenizer::format($dt, 1404, 1, 1, 'N', $en));
        self::assertSame('01', FormatTokenizer::format($dt, 1404, 1, 1, 'W', $en));
        self::assertSame('1404', FormatTokenizer::format($dt, 1404, 1, 1, 'o', $en));
        self::assertSame($dt->format('B'), FormatTokenizer::format($dt, 1404, 1, 1, 'B', $en));
        self::assertSame($dt->format('p'), FormatTokenizer::format($dt, 1404, 1, 1, 'p', $en));

        // 1403-12-30 = 2025-03-20 (leap year, dayOfYear = 365)
        $leapEnd = new DateTimeImmutable('2025-03-20 12:00:00', new DateTimeZone('UTC'));
        self::assertSame('1', FormatTokenizer::format($leapEnd, 1403, 12, 30, 'L', $en));
        self::assertSame('365', FormatTokenizer::format($leapEnd, 1403, 12, 30, 'z', $en));
        self::assertSame('53', FormatTokenizer::format($leapEnd, 1403, 12, 30, 'W', $en));
        self::assertSame('1403', FormatTokenizer::format($leapEnd, 1403, 12, 30, 'o', $en));

        // Upper bound 1633-12-29 = 2255-03-20: o MUST stay 1633, never overflow to 1634
        $max = new DateTimeImmutable('2255-03-20 00:00:00', new DateTimeZone('UTC'));
        self::assertSame('1633', FormatTokenizer::format($max, 1633, 12, 29, 'o', $en));
        self::assertSame('0', FormatTokenizer::format($max, 1633, 12, 29, 'L', $en));
        self::assertSame('53', FormatTokenizer::format($max, 1633, 12, 29, 'W', $en));
    }

    public function testGregorianAsciiTokensStayUnlocalizedWithPersianDigits(): void
    {
        $dt = new DateTimeImmutable('2025-03-21 15:05:09', new DateTimeZone('UTC'));
        $options = new FormatOptions(locale: 'fa', persianDigits: true);

        foreach (['c', 'r', 'U', 'X', 'x', 'e', 'T'] as $token) {
            self::assertSame(
                $dt->format($token),
                FormatTokenizer::format($dt, 1404, 1, 1, $token, $options),
                "Token '{$token}' must stay unlocalized Gregorian ASCII.",
            );
        }

        // Offset p and Swatch B are digit-localized when persianDigits is true
        self::assertSame('۱۴۰۴-۰۱-۰۱', FormatTokenizer::format($dt, 1404, 1, 1, 'Y-m-d', $options));
        self::assertSame('Z', FormatTokenizer::format($dt, 1404, 1, 1, 'p', $options));
        $tehran = new DateTimeImmutable('2025-03-21 15:05:09', new DateTimeZone('Asia/Tehran'));
        self::assertSame('+۰۳:۳۰', FormatTokenizer::format($tehran, 1404, 1, 1, 'p', $options));
    }

    public function testAmPmAndOrdinalSuffix(): void
    {
        $am = new DateTimeImmutable('2025-03-21 09:00:00', new DateTimeZone('UTC'));
        $pm = new DateTimeImmutable('2025-03-21 15:00:00', new DateTimeZone('UTC'));

        $en = new FormatOptions(locale: 'en');
        $fa = new FormatOptions(locale: 'fa');

        self::assertSame('am AM', FormatTokenizer::format($am, 1404, 1, 1, 'a A', $en));
        self::assertSame('pm PM', FormatTokenizer::format($pm, 1404, 1, 1, 'a A', $en));
        self::assertSame('ق.ظ ق.ظ', FormatTokenizer::format($am, 1404, 1, 1, 'a A', $fa));
        self::assertSame('ب.ظ ب.ظ', FormatTokenizer::format($pm, 1404, 1, 1, 'a A', $fa));

        self::assertSame('st', FormatTokenizer::format($am, 1404, 1, 1, 'S', $en));
        self::assertSame('nd', FormatTokenizer::format($am, 1404, 1, 2, 'S', $en));
        self::assertSame('rd', FormatTokenizer::format($am, 1404, 1, 3, 'S', $en));
        self::assertSame('th', FormatTokenizer::format($am, 1404, 1, 11, 'S', $en));
        self::assertSame('th', FormatTokenizer::format($am, 1404, 1, 12, 'S', $en));
        self::assertSame('th', FormatTokenizer::format($am, 1404, 1, 13, 'S', $en));
        self::assertSame('st', FormatTokenizer::format($am, 1404, 1, 21, 'S', $en));
        self::assertSame('', FormatTokenizer::format($am, 1404, 1, 1, 'S', $fa));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function kurdishOffsetProvider(): iterable
    {
        yield 'ckb shifts Y, y, o by +1321' => ['ckb', '2725 25 2725'];
        yield 'fa ignores kurdishOffset' => ['fa', '1404 04 1404'];
        yield 'fa-AF ignores kurdishOffset' => ['fa-AF', '1404 04 1404'];
        yield 'ps ignores kurdishOffset' => ['ps', '1404 04 1404'];
        yield 'tg ignores kurdishOffset' => ['tg', '1404 04 1404'];
        yield 'en ignores kurdishOffset' => ['en', '1404 04 1404'];
    }

    #[DataProvider('kurdishOffsetProvider')]
    public function testKurdishOffsetAppliesOnlyToCkb(string $locale, string $expected): void
    {
        $dt = new DateTimeImmutable('2025-03-21 12:00:00', new DateTimeZone('UTC'));
        $options = new FormatOptions(locale: $locale, kurdishOffset: true);

        self::assertSame($expected, FormatTokenizer::format($dt, 1404, 1, 1, 'Y y o', $options));
    }
}
