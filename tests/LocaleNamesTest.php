<?php

declare(strict_types=1);

namespace Dynamatic\Jalali\Tests;

use Dynamatic\Jalali\LocaleNames;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LocaleNamesTest extends TestCase
{
    /**
     * @return list<array{0: string}>
     */
    public static function supportedLocalesProvider(): array
    {
        return [
            ['fa'],
            ['fa-AF'],
            ['ps'],
            ['ckb'],
            ['tg'],
            ['en'],
        ];
    }

    public function testKurdishYearOffsetConstant(): void
    {
        self::assertSame(1321, LocaleNames::KURDISH_YEAR_OFFSET);
    }

    #[DataProvider('supportedLocalesProvider')]
    public function testMonthsAreZeroIndexedWithTwelveItems(string $locale): void
    {
        $months = LocaleNames::months($locale);
        $shortMonths = LocaleNames::shortMonths($locale);

        self::assertCount(12, $months);
        self::assertCount(12, $shortMonths);
        self::assertTrue(array_is_list($months));
        self::assertTrue(array_is_list($shortMonths));

        foreach ($months as $month) {
            self::assertNotSame('', $month);
        }

        foreach ($shortMonths as $shortMonth) {
            self::assertNotSame('', $shortMonth);
        }
    }

    #[DataProvider('supportedLocalesProvider')]
    public function testWeekdaysAreSaturdayFirstWithSevenItems(string $locale): void
    {
        $weekdays = LocaleNames::weekdays($locale);
        $shortWeekdays = LocaleNames::shortWeekdays($locale);

        self::assertCount(7, $weekdays);
        self::assertCount(7, $shortWeekdays);
        self::assertTrue(array_is_list($weekdays));
        self::assertTrue(array_is_list($shortWeekdays));

        foreach ($weekdays as $weekday) {
            self::assertNotSame('', $weekday);
        }

        foreach ($shortWeekdays as $shortWeekday) {
            self::assertNotSame('', $shortWeekday);
        }
    }

    #[DataProvider('supportedLocalesProvider')]
    public function testAmPmReturnsTwoNonEmptyItems(string $locale): void
    {
        $amPm = LocaleNames::amPm($locale);

        self::assertCount(2, $amPm);
        self::assertArrayHasKey(0, $amPm);
        self::assertArrayHasKey(1, $amPm);
        self::assertNotSame('', $amPm[0]);
        self::assertNotSame('', $amPm[1]);
    }

    public function testCanonicalLocaleValues(): void
    {
        self::assertSame('فروردین', LocaleNames::months('fa')[0]);
        self::assertSame('اسفند', LocaleNames::months('fa')[11]);
        self::assertSame('شنبه', LocaleNames::weekdays('fa')[0]);
        self::assertSame('جمعه', LocaleNames::weekdays('fa')[6]);
        self::assertSame(['ق.ظ', 'ب.ظ'], LocaleNames::amPm('fa'));

        self::assertSame('حمل', LocaleNames::months('fa-AF')[0]);
        self::assertSame('حوت', LocaleNames::months('fa-AF')[11]);
        self::assertSame(['ق.ظ', 'ب.ظ'], LocaleNames::amPm('fa-AF'));

        self::assertSame('Farvardin', LocaleNames::months('en')[0]);
        self::assertSame('Esfand', LocaleNames::months('en')[11]);
        self::assertSame('Shanbeh', LocaleNames::weekdays('en')[0]);
        self::assertSame('Jomeh', LocaleNames::weekdays('en')[6]);
        self::assertSame(['AM', 'PM'], LocaleNames::amPm('en'));
    }

    public function testPashtoUsesPersianKafNotArabicKaf(): void
    {
        $psMonths = LocaleNames::months('ps');
        $psShortMonths = LocaleNames::shortMonths('ps');
        $psWeekdays = LocaleNames::weekdays('ps');

        // Last month "کب" must use U+06A9, never Arabic U+0643.
        self::assertSame("\u{06A9}ب", $psMonths[11]);
        self::assertSame("\u{06A9}ب", $psShortMonths[11]);

        $all = array_merge(
            $psMonths,
            $psShortMonths,
            $psWeekdays,
            LocaleNames::shortWeekdays('ps'),
            LocaleNames::amPm('ps'),
        );

        foreach ($all as $label) {
            self::assertStringNotContainsString("\u{0643}", $label);
        }
    }

    public function testKurdishSoraniUsesAuthenticLetters(): void
    {
        $combined = implode(' ', array_merge(
            LocaleNames::months('ckb'),
            LocaleNames::weekdays('ckb'),
        ));

        self::assertStringContainsString("\u{06D5}", $combined); // ە
        self::assertStringContainsString("\u{06B5}", $combined); // ڵ
        self::assertStringContainsString("\u{0695}", $combined); // ڕ
        self::assertStringContainsString("\u{06CE}", $combined); // ێ
        self::assertStringContainsString("\u{06A9}", $combined); // ک
        self::assertStringContainsString("\u{06CC}", $combined); // ی
        self::assertStringNotContainsString("\u{0643}", $combined); // no Arabic ك
        self::assertStringNotContainsString("\u{064A}", $combined); // no Arabic ي
    }

    public function testTajikUsesOfficialCyrillicScript(): void
    {
        $tgMonths = LocaleNames::months('tg');
        $tgWeekdays = LocaleNames::weekdays('tg');

        self::assertSame('Фарвардин', $tgMonths[0]);
        self::assertSame('Исфанд', $tgMonths[11]);
        self::assertSame('Шанбе', $tgWeekdays[0]);
        self::assertSame('Ҷумъа', $tgWeekdays[6]);

        foreach (array_merge($tgMonths, $tgWeekdays) as $label) {
            self::assertMatchesRegularExpression('/^\p{Cyrillic}+$/u', $label);
        }
    }

    /**
     * @return list<array{0: string, 1: callable(string): array<int, string>}>
     */
    public static function accessorMethodsProvider(): array
    {
        return [
            ['months', static fn (string $locale): array => LocaleNames::months($locale)],
            ['shortMonths', static fn (string $locale): array => LocaleNames::shortMonths($locale)],
            ['weekdays', static fn (string $locale): array => LocaleNames::weekdays($locale)],
            ['shortWeekdays', static fn (string $locale): array => LocaleNames::shortWeekdays($locale)],
            ['amPm', static fn (string $locale): array => LocaleNames::amPm($locale)],
        ];
    }

    /**
     * @param callable(string): array<int, string> $accessor
     */
    #[DataProvider('accessorMethodsProvider')]
    public function testUnknownLocaleThrowsInvalidArgumentException(string $method, callable $accessor): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('fr');

        $accessor('fr');
    }
}
