<?php

declare(strict_types=1);

namespace Dynamatic\Jalali\Tests;

use DateTimeImmutable;
use DateTimeZone;
use Dynamatic\Jalali\FormatOptions;
use Dynamatic\Jalali\JalaliDate;
use InvalidArgumentException;
use OutOfRangeException;
use PHPUnit\Framework\TestCase;

final class JalaliDateTest extends TestCase
{
    public function testNowDefaultsToUtcAndReturnsValidDate(): void
    {
        $now = JalaliDate::now();
        self::assertSame('UTC', $now->timezone()->getName());
        self::assertGreaterThanOrEqual(1178, $now->year());
        self::assertLessThanOrEqual(1633, $now->year());
    }

    public function testFromGregorianAndFromJalaliLockMicrosecondsAndDefaultToUtc(): void
    {
        $fromG = JalaliDate::fromGregorian(2025, 3, 21, 14, 30, 45);
        $fromJ = JalaliDate::fromJalali(1404, 1, 1, 14, 30, 45);

        self::assertSame('UTC', $fromG->timezone()->getName());
        self::assertSame('UTC', $fromJ->timezone()->getName());
        self::assertSame('000000', $fromG->toDateTimeImmutable()->format('u'));
        self::assertSame('000000', $fromJ->toDateTimeImmutable()->format('u'));
        self::assertSame($fromG->timestamp(), $fromJ->timestamp());
        self::assertSame(1404, $fromG->year());
        self::assertSame(1, $fromG->month());
        self::assertSame(1, $fromG->day());
        self::assertSame(14, $fromG->hour());
        self::assertSame(30, $fromG->minute());
        self::assertSame(45, $fromG->second());
        self::assertFalse($fromG->isLeapYear());
        self::assertSame(31, $fromG->daysInMonth());
    }

    public function testFromTimestampAndFromDateTimePreserveTimezone(): void
    {
        $tehran = new DateTimeZone('Asia/Tehran');
        $dt = new DateTimeImmutable('2025-03-21 10:15:20.123456', $tehran);
        $fromDt = JalaliDate::fromDateTime($dt);

        self::assertSame('Asia/Tehran', $fromDt->timezone()->getName());
        self::assertSame('123456', $fromDt->toDateTimeImmutable()->format('u'));
        self::assertSame($dt->getTimestamp(), $fromDt->timestamp());

        $fromTs = JalaliDate::fromTimestamp($dt->getTimestamp(), $tehran);
        self::assertSame('Asia/Tehran', $fromTs->timezone()->getName());
        self::assertSame($fromDt->timestamp(), $fromTs->timestamp());
        self::assertSame(1404, $fromTs->year());
        self::assertSame(1, $fromTs->month());
        self::assertSame(1, $fromTs->day());
    }

    public function testWithTimezoneConvertsInstantAndValidatesBounds(): void
    {
        $utc = JalaliDate::fromJalali(1404, 1, 1, 22, 0, 0, new DateTimeZone('UTC'));
        $tehran = $utc->withTimezone(new DateTimeZone('Asia/Tehran'));

        // UTC is immutable
        self::assertSame('UTC', $utc->timezone()->getName());
        self::assertSame(1, $utc->day());
        // Tehran is UTC+03:30 (post-DST abolition)
        self::assertSame('Asia/Tehran', $tehran->timezone()->getName());
        self::assertSame(2, $tehran->day());
        self::assertSame(1, $tehran->hour());
        self::assertSame(30, $tehran->minute());
        self::assertSame($utc->timestamp(), $tehran->timestamp());

        // Shifting min boundary west of UTC falls before 1799-03-21
        $minUtc = JalaliDate::fromJalali(1178, 1, 1, 0, 0, 0, new DateTimeZone('UTC'));
        $this->expectException(OutOfRangeException::class);
        $minUtc->withTimezone(new DateTimeZone('America/New_York'));
    }

    public function testHistoricalTehranDstTransitionAndAddDaysCalendarPreservation(): void
    {
        $tehran = new DateTimeZone('Asia/Tehran');

        // Historical DST spring-forward in Iran: 1399/01/02 = 2020-03-21 (00:00 -> 01:00)
        $spring1399 = JalaliDate::fromJalali(1399, 1, 2, 0, 0, 0, $tehran);
        self::assertSame(1, $spring1399->hour());

        // Historical DST spring-forward in Iran: 1400/01/02 = 2021-03-22 (00:00 -> 01:00)
        $spring1400 = JalaliDate::fromJalali(1400, 1, 2, 0, 0, 0, $tehran);
        self::assertSame(1, $spring1400->hour());

        // Calendar-day addDays() across spring-forward preserves wall-clock time-of-day
        $beforeDst = JalaliDate::fromJalali(1399, 1, 1, 12, 30, 0, $tehran);
        $afterDst = $beforeDst->addDays(1);
        self::assertSame(1399, $afterDst->year());
        self::assertSame(1, $afterDst->month());
        self::assertSame(2, $afterDst->day());
        self::assertSame(12, $afterDst->hour());
        self::assertSame(30, $afterDst->minute());
        self::assertSame('Asia/Tehran', $afterDst->timezone()->getName());

        // Post-DST abolition (1402+): no jump on 1404/01/02
        $postAbolition = JalaliDate::fromJalali(1404, 1, 2, 0, 0, 0, $tehran);
        self::assertSame(0, $postAbolition->hour());
    }

    public function testWeekdayAndDayOfYear(): void
    {
        // 1404/01/01 = 2025-03-21 (Friday) -> Saturday-first weekday = 6
        $nowruz1404 = JalaliDate::fromJalali(1404, 1, 1);
        self::assertSame(6, $nowruz1404->weekday());
        self::assertSame(1, $nowruz1404->dayOfYear());

        // Next day: Saturday -> weekday = 0
        $saturday = $nowruz1404->addDays(1);
        self::assertSame(0, $saturday->weekday());
        self::assertSame(2, $saturday->dayOfYear());

        // Last day of leap year 1403 -> dayOfYear = 366
        $leapEnd = JalaliDate::fromJalali(1403, 12, 30);
        self::assertSame(366, $leapEnd->dayOfYear());

        // Last day of common year 1404 -> dayOfYear = 365
        $commonEnd = JalaliDate::fromJalali(1404, 12, 29);
        self::assertSame(365, $commonEnd->dayOfYear());
    }

    public function testDiffCalculatesInterval(): void
    {
        $a = JalaliDate::fromJalali(1404, 1, 1);
        $b = JalaliDate::fromJalali(1404, 1, 11);

        $diff = $a->diff($b);
        self::assertSame(10, $diff->days);
        self::assertSame(0, $diff->invert);

        $reverse = $b->diff($a);
        self::assertSame(10, $reverse->days);
        self::assertSame(1, $reverse->invert);

        $abs = $b->diff($a, true);
        self::assertSame(10, $abs->days);
        self::assertSame(0, $abs->invert);
    }

    public function testAddMonthsAndAddYearsClampDeterministically(): void
    {
        $sh31 = JalaliDate::fromJalali(1404, 6, 31, 9, 15, 30);

        $plusOneMonth = $sh31->addMonths(1);
        self::assertSame([1404, 7, 30], [$plusOneMonth->year(), $plusOneMonth->month(), $plusOneMonth->day()]);
        self::assertSame([9, 15, 30], [$plusOneMonth->hour(), $plusOneMonth->minute(), $plusOneMonth->second()]);

        $plusSixMonths = $sh31->addMonths(6);
        self::assertSame([1404, 12, 29], [$plusSixMonths->year(), $plusSixMonths->month(), $plusSixMonths->day()]);
        self::assertSame([9, 15, 30], [$plusSixMonths->hour(), $plusSixMonths->minute(), $plusSixMonths->second()]);

        // Original is immutable
        self::assertSame([1404, 6, 31], [$sh31->year(), $sh31->month(), $sh31->day()]);

        // Negative month subtraction
        $minusOneYear = JalaliDate::fromJalali(1403, 12, 30)->addMonths(-12);
        self::assertSame([1402, 12, 29], [$minusOneYear->year(), $minusOneYear->month(), $minusOneYear->day()]);

        // addYears clamping
        $leapDay = JalaliDate::fromJalali(1403, 12, 30, 18, 45, 0);
        $nextYear = $leapDay->addYears(1);
        self::assertSame([1404, 12, 29], [$nextYear->year(), $nextYear->month(), $nextYear->day()]);
        self::assertSame([18, 45, 0], [$nextYear->hour(), $nextYear->minute(), $nextYear->second()]);
    }

    public function testArithmeticOutOfRangeThrows(): void
    {
        $max = JalaliDate::fromJalali(1633, 12, 29);

        try {
            $max->addYears(1);
            self::fail('Expected OutOfRangeException for addYears beyond max');
        } catch (OutOfRangeException) {
            $this->addToAssertionCount(1);
        }

        try {
            $max->addMonths(1);
            self::fail('Expected OutOfRangeException for addMonths beyond max');
        } catch (OutOfRangeException) {
            $this->addToAssertionCount(1);
        }

        $min = JalaliDate::fromJalali(1178, 1, 1);
        $this->expectException(OutOfRangeException::class);
        $min->addDays(-1);
    }

    public function testBoundaryMethods(): void
    {
        $date = JalaliDate::fromJalali(1403, 5, 17, 13, 25, 50, new DateTimeZone('Asia/Tehran'));

        $sod = $date->startOfDay();
        self::assertSame(
            [1403, 5, 17, 0, 0, 0],
            [$sod->year(), $sod->month(), $sod->day(), $sod->hour(), $sod->minute(), $sod->second()]
        );
        self::assertSame('000000', $sod->toDateTimeImmutable()->format('u'));
        self::assertSame('Asia/Tehran', $sod->timezone()->getName());

        $eod = $date->endOfDay();
        self::assertSame(
            [1403, 5, 17, 23, 59, 59],
            [$eod->year(), $eod->month(), $eod->day(), $eod->hour(), $eod->minute(), $eod->second()]
        );
        self::assertSame('999999', $eod->toDateTimeImmutable()->format('u'));

        $som = $date->startOfMonth();
        self::assertSame(
            [1403, 5, 1, 0, 0, 0],
            [$som->year(), $som->month(), $som->day(), $som->hour(), $som->minute(), $som->second()]
        );

        $eom = $date->endOfMonth();
        self::assertSame(
            [1403, 5, 31, 23, 59, 59],
            [$eom->year(), $eom->month(), $eom->day(), $eom->hour(), $eom->minute(), $eom->second()]
        );

        $soy = $date->startOfYear();
        self::assertSame(
            [1403, 1, 1, 0, 0, 0],
            [$soy->year(), $soy->month(), $soy->day(), $soy->hour(), $soy->minute(), $soy->second()]
        );

        $eoy = $date->endOfYear();
        self::assertSame(
            [1403, 12, 30, 23, 59, 59],
            [$eoy->year(), $eoy->month(), $eoy->day(), $eoy->hour(), $eoy->minute(), $eoy->second()]
        );
    }

    public function testParseAcceptsValidYearFirstFormatsAndNormalizesScripts(): void
    {
        $a = JalaliDate::parse('1404-05-03');
        self::assertSame(
            [1404, 5, 3, 0, 0, 0],
            [$a->year(), $a->month(), $a->day(), $a->hour(), $a->minute(), $a->second()]
        );

        $b = JalaliDate::parse('  ۱۴۰۴/۵/۳ ۱۴:۰۵:۰۹  ');
        self::assertSame(
            [1404, 5, 3, 14, 5, 9],
            [$b->year(), $b->month(), $b->day(), $b->hour(), $b->minute(), $b->second()]
        );

        $c = JalaliDate::parse('١٤٠٤-٠١-٠١T08:30');
        self::assertSame(
            [1404, 1, 1, 8, 30, 0],
            [$c->year(), $c->month(), $c->day(), $c->hour(), $c->minute(), $c->second()]
        );
    }

    public function testParseRejectsAmbiguousInvalidAndOutOfRangeInputs(): void
    {
        $invalids = [
            '05/03/1404',
            '1404-05/03',
            '1404/12/30',
            '1404/07/31',
            '1404-05-03 extra',
            '1404-05-03 25:00',
            "\xFF\xFE",
        ];

        foreach ($invalids as $bad) {
            try {
                JalaliDate::parse($bad);
                self::fail(sprintf('Expected InvalidArgumentException for parse("%s")', $bad));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->expectException(OutOfRangeException::class);
        JalaliDate::parse('2026-12-26');
    }

    public function testFromFormatSupportsTokensLocalesEscapesAndRejectsErrors(): void
    {
        $fa = JalaliDate::fromFormat('j F Y', '۱ فروردين ۱۴۰۴'); // Arabic yeh normalized
        self::assertSame([1404, 1, 1], [$fa->year(), $fa->month(), $fa->day()]);

        $en = JalaliDate::fromFormat('j F Y H:i:s', '1 farvardin 1404 08:09:10', null, 'en');
        self::assertSame(
            [1404, 1, 1, 8, 9, 10],
            [$en->year(), $en->month(), $en->day(), $en->hour(), $en->minute(), $en->second()]
        );

        $tg = JalaliDate::fromFormat('d F Y', '01 фарвардин 1404', null, 'tg');
        self::assertSame([1404, 1, 1], [$tg->year(), $tg->month(), $tg->day()]);

        $escaped = JalaliDate::fromFormat('d/m/Y \a\t G:i', '05/02/1404 at 9:07');
        self::assertSame(
            [1404, 2, 5, 9, 7, 0],
            [
                $escaped->year(),
                $escaped->month(),
                $escaped->day(),
                $escaped->hour(),
                $escaped->minute(),
                $escaped->second(),
            ]
        );

        // Missing required tokens
        try {
            JalaliDate::fromFormat('j F', '1 فروردین');
            self::fail('Expected InvalidArgumentException when year token is missing');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        // Trailing garbage
        try {
            JalaliDate::fromFormat('Y-m-d', '1404-01-01 xyz');
            self::fail('Expected InvalidArgumentException on trailing characters');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        // Invalid UTF-8
        $this->expectException(InvalidArgumentException::class);
        JalaliDate::fromFormat('Y-m-d', "\x80\x81");
    }

    public function testFormatWithFormatOptionsAndKurdishOffset(): void
    {
        $date = JalaliDate::fromJalali(1404, 1, 1, 9, 5, 0);

        self::assertSame('1404/01/01', $date->format('Y/m/d'));
        self::assertSame('۱۴۰۴/۰۱/۰۱', $date->format('Y/m/d', new FormatOptions(persianDigits: true)));
        self::assertSame('1 فروردین 1404', $date->format('F j, Y', new FormatOptions(normalizeOrder: true)));

        // Kurdish offset shifts display year ONLY for ckb
        $ckb = $date->format('Y', new FormatOptions(locale: 'ckb', kurdishOffset: true));
        self::assertSame('2725', $ckb);
        self::assertSame(1404, $date->year());

        // Ignored for non-ckb locales
        $fa = $date->format('Y', new FormatOptions(locale: 'fa', kurdishOffset: true));
        self::assertSame('1404', $fa);
    }

    public function testFormatOptionsRejectsUnsupportedLocaleFailFast(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new FormatOptions(locale: 'de');
    }

    public function testInvalidTimeThrowsInvalidArgumentException(): void
    {
        $this->expectException(InvalidArgumentException::class);
        JalaliDate::fromJalali(1404, 1, 1, 24, 0, 0);
    }

    public function testExtremeOffsetsThrowOutOfRangeExceptionWithoutOverflow(): void
    {
        $date = JalaliDate::fromJalali(1404, 1, 1);

        foreach (
            [
                static fn (): JalaliDate => $date->addDays(PHP_INT_MAX),
                static fn (): JalaliDate => $date->addDays(PHP_INT_MIN),
                static fn (): JalaliDate => $date->addMonths(PHP_INT_MAX),
                static fn (): JalaliDate => $date->addMonths(PHP_INT_MIN),
                static fn (): JalaliDate => $date->addYears(PHP_INT_MAX),
                static fn (): JalaliDate => $date->addYears(PHP_INT_MIN),
            ] as $call
        ) {
            try {
                $call();
                self::fail('Expected OutOfRangeException for extreme offset.');
            } catch (OutOfRangeException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testFromFormatRejectsTruncatedInputsWithInvalidArgumentException(): void
    {
        $cases = [
            ['Y/m/d', '1404'],
            ['j F Y', '12'],
            ['jF', '12'],
            ['Y-F', '1404-'],
            ['j F Y', '12 فروردین'],
        ];

        foreach ($cases as [$format, $input]) {
            try {
                JalaliDate::fromFormat($format, $input);
                self::fail(
                    sprintf('Expected InvalidArgumentException for format "%s" and input "%s".', $format, $input)
                );
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
