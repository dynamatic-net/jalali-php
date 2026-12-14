<?php

declare(strict_types=1);

namespace Dynamatic\Jalali;

use InvalidArgumentException;
use OutOfRangeException;

/**
 * Exact, stateless break-table calendar math between Jalali (Solar Hijri / Shamsi)
 * and Gregorian calendars over the verified bijective range:
 * 1178-01-01..1633-12-29 SH <-> 1799-03-21..2255-03-20 CE (166,550 days).
 *
 * All public methods validate inputs strictly and never perform silent rollover
 * or fall back to an alternative calendar formula.
 */
final class CalendarMath
{
    public const MIN_JALALI_YEAR = 1178;
    public const MAX_JALALI_YEAR = 1633;
    public const MIN_GREGORIAN_DATE = '1799-03-21';
    public const MAX_GREGORIAN_DATE = '2255-03-20';
    public const MIN_JDN = 2378211;
    public const MAX_JDN = 2544760;

    /**
     * Canonical break years defining Iranian leap-year cycles.
     *
     * @var list<int>
     */
    private const BREAKS = [
        -61,
        9,
        38,
        199,
        426,
        686,
        756,
        818,
        1111,
        1181,
        1210,
        1635,
        2060,
        2097,
        2192,
        2262,
        2324,
        2394,
        2456,
        3178,
    ];

    /**
     * Standard month lengths for non-leap Gregorian years (1-indexed).
     *
     * @var array<int, int>
     */
    private const GREGORIAN_MONTH_DAYS = [
        1 => 31,
        2 => 28,
        3 => 31,
        4 => 30,
        5 => 31,
        6 => 30,
        7 => 31,
        8 => 31,
        9 => 30,
        10 => 31,
        11 => 30,
        12 => 31,
    ];

    /**
     * Pure static memoization cache for break-table year boundaries.
     * Keyed by Jalali year; value is [leap, gregorianYear, marchDay, jdn1f].
     *
     * @var array<int, array{0: int, 1: int, 2: int, 3: int}>
     */
    private static array $jalCalCache = [];

    /**
     * Converts a validated Gregorian date into its Jalali equivalent.
     *
     * @return array{0: int, 1: int, 2: int} [year, month, day]
     *
     * @throws InvalidArgumentException If the Gregorian date is impossible.
     * @throws OutOfRangeException If the Gregorian date is outside 1799-03-21..2255-03-20.
     */
    public static function toJalali(int $gy, int $gm, int $gd): array
    {
        self::assertValidGregorianDate($gy, $gm, $gd);

        $jdn = self::gregorianToJdn($gy, $gm, $gd);
        $jy = $gy - 621;
        [$leap, , , $jdn1f] = self::jalCal($jy);

        $k = $jdn - $jdn1f;
        if ($k >= 0) {
            if ($k <= 185) {
                return [$jy, 1 + intdiv($k, 31), ($k % 31) + 1];
            }

            $k -= 186;

            return [$jy, 7 + intdiv($k, 30), ($k % 30) + 1];
        }

        $jy -= 1;
        $k += 179;
        if ($leap === 1) {
            $k += 1;
        }

        return [$jy, 7 + intdiv($k, 30), ($k % 30) + 1];
    }

    /**
     * Converts a validated Jalali date into its Gregorian equivalent.
     *
     * @return array{0: int, 1: int, 2: int} [year, month, day]
     *
     * @throws OutOfRangeException If the Jalali year is outside 1178..1633.
     * @throws InvalidArgumentException If the Jalali month or day is invalid.
     */
    public static function toGregorian(int $jy, int $jm, int $jd): array
    {
        self::assertValidJalaliYear($jy);

        if ($jm < 1 || $jm > 12) {
            throw new InvalidArgumentException(
                sprintf('Jalali month %d is invalid; expected 1..12.', $jm)
            );
        }

        [$leap, , , $jdn1f] = self::jalCal($jy);
        $maxDay = $jm <= 6 ? 31 : ($jm <= 11 ? 30 : ($leap === 0 ? 30 : 29));
        if ($jd < 1 || $jd > $maxDay) {
            throw new InvalidArgumentException(
                sprintf('Jalali date %04d-%02d-%02d is invalid.', $jy, $jm, $jd)
            );
        }

        $dayOffset = $jm <= 6
            ? ($jm - 1) * 31
            : 186 + ($jm - 7) * 30;

        return self::jdnToGregorian($jdn1f + $dayOffset + ($jd - 1));
    }

    /**
     * Returns whether the given Jalali year is a leap year (366 days).
     *
     * @throws OutOfRangeException If the Jalali year is outside 1178..1633.
     */
    public static function isLeapYear(int $jy): bool
    {
        self::assertValidJalaliYear($jy);

        return self::jalCal($jy)[0] === 0;
    }

    /**
     * Returns whether the given Gregorian year is a leap year using the exact 4/100/400 rule.
     */
    public static function isGregorianLeapYear(int $gy): bool
    {
        return ($gy % 4 === 0 && $gy % 100 !== 0) || ($gy % 400 === 0);
    }

    /**
     * Returns the number of days in the given Jalali month.
     *
     * @throws OutOfRangeException If the Jalali year is outside 1178..1633.
     * @throws InvalidArgumentException If the Jalali month is outside 1..12.
     */
    public static function daysInMonth(int $jy, int $jm): int
    {
        self::assertValidJalaliYear($jy);

        if ($jm < 1 || $jm > 12) {
            throw new InvalidArgumentException(
                sprintf('Jalali month %d is invalid; expected 1..12.', $jm)
            );
        }

        if ($jm <= 6) {
            return 31;
        }

        if ($jm <= 11) {
            return 30;
        }

        return self::jalCal($jy)[0] === 0 ? 30 : 29;
    }

    /**
     * Returns the number of days in the given Gregorian month.
     *
     * @throws InvalidArgumentException If the Gregorian month is outside 1..12.
     */
    public static function daysInGregorianMonth(int $gy, int $gm): int
    {
        if ($gm < 1 || $gm > 12) {
            throw new InvalidArgumentException(
                sprintf('Gregorian month %d is invalid; expected 1..12.', $gm)
            );
        }

        if ($gm === 2 && self::isGregorianLeapYear($gy)) {
            return 29;
        }

        return self::GREGORIAN_MONTH_DAYS[$gm];
    }

    /**
     * Validates that a Jalali date is within supported bounds and calendrically possible.
     *
     * @throws OutOfRangeException If the Jalali year is outside 1178..1633.
     * @throws InvalidArgumentException If the Jalali month or day is invalid.
     */
    public static function assertValidJalaliDate(int $jy, int $jm, int $jd): void
    {
        self::assertValidJalaliYear($jy);

        $maxDay = self::daysInMonth($jy, $jm);
        if ($jd < 1 || $jd > $maxDay) {
            throw new InvalidArgumentException(
                sprintf('Jalali date %04d-%02d-%02d is invalid.', $jy, $jm, $jd)
            );
        }
    }

    /**
     * Validates that a Gregorian date is calendrically possible first,
     * then verifies it falls within 1799-03-21..2255-03-20.
     *
     * @throws InvalidArgumentException If the Gregorian date is impossible.
     * @throws OutOfRangeException If the Gregorian date is outside 1799-03-21..2255-03-20.
     */
    public static function assertValidGregorianDate(int $gy, int $gm, int $gd): void
    {
        $maxDay = self::daysInGregorianMonth($gy, $gm);
        if ($gd < 1 || $gd > $maxDay) {
            throw new InvalidArgumentException(
                sprintf('Gregorian date %04d-%02d-%02d is invalid.', $gy, $gm, $gd)
            );
        }

        if (
            $gy < 1799
            || $gy > 2255
            || ($gy === 1799 && ($gm < 3 || ($gm === 3 && $gd < 21)))
            || ($gy === 2255 && ($gm > 3 || ($gm === 3 && $gd > 20)))
        ) {
            throw new OutOfRangeException(
                sprintf(
                    'Gregorian date %04d-%02d-%02d is out of supported range (%s..%s).',
                    $gy,
                    $gm,
                    $gd,
                    self::MIN_GREGORIAN_DATE,
                    self::MAX_GREGORIAN_DATE
                )
            );
        }
    }

    /**
     * Converts a Gregorian date to a Julian Day Number (JDN).
     */
    private static function gregorianToJdn(int $gy, int $gm, int $gd): int
    {
        $a = intdiv(14 - $gm, 12);
        $y = $gy + 4800 - $a;
        $m = $gm + 12 * $a - 3;

        return $gd
            + intdiv(153 * $m + 2, 5)
            + 365 * $y
            + intdiv($y, 4)
            - intdiv($y, 100)
            + intdiv($y, 400)
            - 32045;
    }

    /**
     * Converts a Julian Day Number (JDN) to a Gregorian date tuple.
     *
     * @return array{0: int, 1: int, 2: int} [year, month, day]
     */
    private static function jdnToGregorian(int $jdn): array
    {
        $a = $jdn + 32044;
        $b = intdiv(4 * $a + 3, 146097);
        $c = $a - intdiv(146097 * $b, 4);
        $d = intdiv(4 * $c + 3, 1461);
        $e = $c - intdiv(1461 * $d, 4);
        $m = intdiv(5 * $e + 2, 153);

        $gd = $e - intdiv(153 * $m + 2, 5) + 1;
        $gm = $m + 3 - 12 * intdiv($m, 10);
        $gy = 100 * $b + $d - 4800 + intdiv($m, 10);

        return [$gy, $gm, $gd];
    }

    /**
     * Computes leap indicator, Gregorian Nowruz date (March day), and JDN for a Jalali year.
     *
     * @return array{0: int, 1: int, 2: int, 3: int} [leap (0 = leap year), gregorianYear, marchDay, jdn1f]
     */
    private static function jalCal(int $jy): array
    {
        if (isset(self::$jalCalCache[$jy])) {
            return self::$jalCalCache[$jy];
        }

        $gy = $jy + 621;
        $leapJ = -14;
        $jp = self::BREAKS[0];
        $jump = 0;

        for ($i = 1, $count = count(self::BREAKS); $i < $count; $i++) {
            $jm = self::BREAKS[$i];
            $jump = $jm - $jp;
            if ($jy < $jm) {
                break;
            }
            $leapJ += intdiv($jump, 33) * 8 + intdiv($jump % 33, 4);
            $jp = $jm;
        }

        $n = $jy - $jp;
        $leapJ += intdiv($n, 33) * 8 + intdiv(($n % 33) + 3, 4);
        if (($jump % 33) === 4 && ($jump - $n) === 4) {
            $leapJ += 1;
        }

        $leapG = intdiv($gy, 4) - intdiv((intdiv($gy, 100) + 1) * 3, 4) - 150;
        $march = 20 + $leapJ - $leapG;

        if (($jump - $n) < 6) {
            $n = $n - $jump + intdiv($jump + 4, 33) * 33;
        }

        $leap = ((($n + 1) % 33) - 1) % 4;
        if ($leap === -1) {
            $leap = 4;
        }

        $result = [$leap, $gy, $march, self::gregorianToJdn($gy, 3, $march)];
        self::$jalCalCache[$jy] = $result;

        return $result;
    }

    /**
     * Ensures the Jalali year falls within the verified break-table range.
     *
     * @throws OutOfRangeException If the Jalali year is outside 1178..1633.
     */
    private static function assertValidJalaliYear(int $jy): void
    {
        if ($jy < self::MIN_JALALI_YEAR || $jy > self::MAX_JALALI_YEAR) {
            throw new OutOfRangeException(
                sprintf(
                    'Jalali year %d is out of supported range (%d..%d).',
                    $jy,
                    self::MIN_JALALI_YEAR,
                    self::MAX_JALALI_YEAR
                )
            );
        }
    }
}
