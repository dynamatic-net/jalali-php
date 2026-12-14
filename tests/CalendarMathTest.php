<?php

declare(strict_types=1);

namespace Dynamatic\Jalali\Tests;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Dynamatic\Jalali\CalendarMath;
use InvalidArgumentException;
use OutOfRangeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CalendarMathTest extends TestCase
{
    public function testConstantsMatchVerifiedBijectiveBounds(): void
    {
        self::assertSame(1178, CalendarMath::MIN_JALALI_YEAR);
        self::assertSame(1633, CalendarMath::MAX_JALALI_YEAR);
        self::assertSame('1799-03-21', CalendarMath::MIN_GREGORIAN_DATE);
        self::assertSame('2255-03-20', CalendarMath::MAX_GREGORIAN_DATE);
        self::assertSame(2378211, CalendarMath::MIN_JDN);
        self::assertSame(2544760, CalendarMath::MAX_JDN);
        self::assertSame(166550, (CalendarMath::MAX_JDN - CalendarMath::MIN_JDN) + 1);
    }

    public function testFull1900To2100RoundTrip(): void
    {
        $cursor = new DateTimeImmutable('1900-01-01', new DateTimeZone('UTC'));
        $end = new DateTimeImmutable('2100-12-31', new DateTimeZone('UTC'));
        $oneDay = new DateInterval('P1D');
        $count = 0;

        while ($cursor <= $end) {
            $gy = (int) $cursor->format('Y');
            $gm = (int) $cursor->format('n');
            $gd = (int) $cursor->format('j');

            $jalali = CalendarMath::toJalali($gy, $gm, $gd);
            $roundTrip = CalendarMath::toGregorian($jalali[0], $jalali[1], $jalali[2]);

            self::assertSame(
                [$gy, $gm, $gd],
                $roundTrip,
                sprintf('Round-trip mismatch for %04d-%02d-%02d', $gy, $gm, $gd)
            );
            self::assertGreaterThanOrEqual(1, $jalali[2]);
            self::assertLessThanOrEqual(CalendarMath::daysInMonth($jalali[0], $jalali[1]), $jalali[2]);

            $cursor = $cursor->add($oneDay);
            $count++;
        }

        self::assertSame(73414, $count);
    }

    public function testFullBijectiveBoundsRoundTrip(): void
    {
        $cursor = new DateTimeImmutable(CalendarMath::MIN_GREGORIAN_DATE, new DateTimeZone('UTC'));
        $end = new DateTimeImmutable(CalendarMath::MAX_GREGORIAN_DATE, new DateTimeZone('UTC'));
        $oneDay = new DateInterval('P1D');
        $count = 0;

        self::assertSame([1178, 1, 1], CalendarMath::toJalali(1799, 3, 21));
        self::assertSame([1633, 12, 29], CalendarMath::toJalali(2255, 3, 20));
        self::assertSame([1799, 3, 21], CalendarMath::toGregorian(1178, 1, 1));
        self::assertSame([2255, 3, 20], CalendarMath::toGregorian(1633, 12, 29));

        while ($cursor <= $end) {
            $gy = (int) $cursor->format('Y');
            $gm = (int) $cursor->format('n');
            $gd = (int) $cursor->format('j');

            $jalali = CalendarMath::toJalali($gy, $gm, $gd);
            $roundTrip = CalendarMath::toGregorian($jalali[0], $jalali[1], $jalali[2]);

            self::assertSame(
                [$gy, $gm, $gd],
                $roundTrip,
                sprintf('Bounds round-trip mismatch for %04d-%02d-%02d', $gy, $gm, $gd)
            );

            $cursor = $cursor->add($oneDay);
            $count++;
        }

        self::assertSame(166550, $count);
    }

    #[DataProvider('edgeLeapYearsProvider')]
    public function testEdgeJalaliLeapYearsAndDaysInMonth(int $jy, bool $expectedLeap): void
    {
        self::assertSame($expectedLeap, CalendarMath::isLeapYear($jy));
        self::assertSame(31, CalendarMath::daysInMonth($jy, 1));
        self::assertSame(31, CalendarMath::daysInMonth($jy, 6));
        self::assertSame(30, CalendarMath::daysInMonth($jy, 7));
        self::assertSame(30, CalendarMath::daysInMonth($jy, 11));
        self::assertSame($expectedLeap ? 30 : 29, CalendarMath::daysInMonth($jy, 12));
    }

    /**
     * @return iterable<string, array{0: int, 1: bool}>
     */
    public static function edgeLeapYearsProvider(): iterable
    {
        yield '1178 (min, common)' => [1178, false];
        yield '1395 (leap)' => [1395, true];
        yield '1399 (leap)' => [1399, true];
        yield '1403 (leap)' => [1403, true];
        yield '1404 (common)' => [1404, false];
        yield '1407 (common)' => [1407, false];
        yield '1408 (leap)' => [1408, true];
        yield '1411 (common)' => [1411, false];
        yield '1412 (leap)' => [1412, true];
        yield '1633 (max, common)' => [1633, false];
    }

    public function testGregorianCenturyLeapRules(): void
    {
        self::assertFalse(CalendarMath::isGregorianLeapYear(1900));
        self::assertFalse(CalendarMath::isGregorianLeapYear(2100));
        self::assertTrue(CalendarMath::isGregorianLeapYear(2000));
        self::assertTrue(CalendarMath::isGregorianLeapYear(2024));
        self::assertFalse(CalendarMath::isGregorianLeapYear(2025));

        self::assertSame(28, CalendarMath::daysInGregorianMonth(1900, 2));
        self::assertSame(28, CalendarMath::daysInGregorianMonth(2100, 2));
        self::assertSame(29, CalendarMath::daysInGregorianMonth(2000, 2));
    }

    #[DataProvider('outOfRangeJalaliProvider')]
    public function testOutOfRangeJalaliThrows(int $jy, int $jm, int $jd): void
    {
        $this->expectException(OutOfRangeException::class);
        CalendarMath::toGregorian($jy, $jm, $jd);
    }

    /**
     * @return iterable<string, array{0: int, 1: int, 2: int}>
     */
    public static function outOfRangeJalaliProvider(): iterable
    {
        yield 'below min' => [1177, 12, 29];
        yield 'above max' => [1634, 1, 1];
    }

    #[DataProvider('outOfRangeGregorianProvider')]
    public function testOutOfRangeGregorianThrows(int $gy, int $gm, int $gd): void
    {
        $this->expectException(OutOfRangeException::class);
        CalendarMath::toJalali($gy, $gm, $gd);
    }

    /**
     * @return iterable<string, array{0: int, 1: int, 2: int}>
     */
    public static function outOfRangeGregorianProvider(): iterable
    {
        yield 'day before min' => [1799, 3, 20];
        yield 'day after max' => [2255, 3, 21];
    }

    #[DataProvider('invalidJalaliProvider')]
    public function testInvalidJalaliThrows(int $jy, int $jm, int $jd): void
    {
        $this->expectException(InvalidArgumentException::class);
        CalendarMath::toGregorian($jy, $jm, $jd);
    }

    /**
     * @return iterable<string, array{0: int, 1: int, 2: int}>
     */
    public static function invalidJalaliProvider(): iterable
    {
        yield 'common year 1404 Esfand 30' => [1404, 12, 30];
        yield 'max common year 1633 Esfand 30' => [1633, 12, 30];
        yield 'month 13' => [1404, 13, 1];
        yield 'month 0' => [1405, 0, 1];
        yield 'day 31 in Mehr' => [1405, 7, 31];
        yield 'day 0' => [1405, 1, 0];
    }

    #[DataProvider('invalidGregorianProvider')]
    public function testInvalidGregorianThrowsBeforeRangeCheck(int $gy, int $gm, int $gd): void
    {
        $this->expectException(InvalidArgumentException::class);
        CalendarMath::toJalali($gy, $gm, $gd);
    }

    /**
     * @return iterable<string, array{0: int, 1: int, 2: int}>
     */
    public static function invalidGregorianProvider(): iterable
    {
        yield '1900-02-29 non-leap century' => [1900, 2, 29];
        yield '2100-02-29 non-leap century' => [2100, 2, 29];
        yield 'month 0' => [2025, 0, 1];
        yield 'month 13' => [2025, 13, 1];
        yield 'impossible date out of range throws invalid first' => [1700, 2, 29];
        yield 'April 31' => [2025, 4, 31];
    }

    public function testIsLeapYearAndDaysInMonthBounds(): void
    {
        $this->expectException(OutOfRangeException::class);
        CalendarMath::isLeapYear(1177);
    }

    public function testIsLeapYearUpperBound(): void
    {
        $this->expectException(OutOfRangeException::class);
        CalendarMath::isLeapYear(1634);
    }

    public function testDaysInMonthInvalidMonthThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        CalendarMath::daysInMonth(1404, 13);
    }

    public function testDaysInGregorianMonthInvalidMonthThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);
        CalendarMath::daysInGregorianMonth(2025, 0);
    }

    public function testParityWithSharedFixtureVectors(): void
    {
        $fixturePath = __DIR__ . '/fixtures/jalali-vectors.json';
        self::assertFileExists($fixturePath);

        $raw = file_get_contents($fixturePath);
        self::assertNotFalse($raw);

        /** @var array{
         *     schemaVersion: int,
         *     bounds: array{
         *         minJalali: list<int>,
         *         maxJalali: list<int>,
         *         minGregorian: list<int>,
         *         maxGregorian: list<int>,
         *         minJdn: int,
         *         maxJdn: int,
         *         totalDays: int
         *     },
         *     vectors: list<array{
         *         gregorian: list<int>,
         *         jalali: list<int>,
         *         isLeap: bool,
         *         daysInMonth: int,
         *         weekday: int,
         *         tag: string
         *     }>,
         *     invalidJalali: list<list<int>>,
         *     outOfRange: array{
         *         jalali: list<list<int>>,
         *         gregorian: list<list<int>>
         *     }
         * } $data
         */
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(1, $data['schemaVersion']);
        self::assertSame(CalendarMath::MIN_JDN, $data['bounds']['minJdn']);
        self::assertSame(CalendarMath::MAX_JDN, $data['bounds']['maxJdn']);
        self::assertSame(166550, $data['bounds']['totalDays']);
        self::assertNotEmpty($data['vectors']);

        foreach ($data['vectors'] as $vector) {
            [$gy, $gm, $gd] = $vector['gregorian'];
            [$jy, $jm, $jd] = $vector['jalali'];

            self::assertSame([$jy, $jm, $jd], CalendarMath::toJalali($gy, $gm, $gd), $vector['tag']);
            self::assertSame([$gy, $gm, $gd], CalendarMath::toGregorian($jy, $jm, $jd), $vector['tag']);
            self::assertSame($vector['isLeap'], CalendarMath::isLeapYear($jy), $vector['tag']);
            self::assertSame($vector['daysInMonth'], CalendarMath::daysInMonth($jy, $jm), $vector['tag']);

            $dt = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $gy, $gm, $gd), new DateTimeZone('UTC'));
            self::assertSame((((int) $dt->format('w')) + 1) % 7, $vector['weekday'], $vector['tag']);
        }

        foreach ($data['invalidJalali'] as [$jy, $jm, $jd]) {
            try {
                CalendarMath::assertValidJalaliDate($jy, $jm, $jd);
                self::fail(sprintf('Expected InvalidArgumentException for %04d-%02d-%02d', $jy, $jm, $jd));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        foreach ($data['outOfRange']['jalali'] as [$jy, $jm, $jd]) {
            try {
                CalendarMath::assertValidJalaliDate($jy, $jm, $jd);
                self::fail(sprintf('Expected OutOfRangeException for Jalali %04d-%02d-%02d', $jy, $jm, $jd));
            } catch (OutOfRangeException) {
                $this->addToAssertionCount(1);
            }
        }

        foreach ($data['outOfRange']['gregorian'] as [$gy, $gm, $gd]) {
            try {
                CalendarMath::assertValidGregorianDate($gy, $gm, $gd);
                self::fail(sprintf('Expected OutOfRangeException for Gregorian %04d-%02d-%02d', $gy, $gm, $gd));
            } catch (OutOfRangeException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
