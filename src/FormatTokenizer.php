<?php

declare(strict_types=1);

namespace Dynamatic\Jalali;

/**
 * Linear, escape-aware Jalali date format tokenizer.
 *
 * @internal
 */
final class FormatTokenizer
{
    public static function format(
        \DateTimeImmutable $dateTime,
        int $jy,
        int $jm,
        int $jd,
        string $format,
        FormatOptions $options,
    ): string {
        if (preg_match('//u', $format) !== 1) {
            throw new \InvalidArgumentException('Format string must be valid UTF-8.');
        }

        $locale = $options->locale;
        $persianDigits = $options->persianDigits;
        $displayYear = ($options->kurdishOffset && $locale === 'ckb')
            ? $jy + LocaleNames::KURDISH_YEAR_OFFSET
            : $jy;

        $weekday = ((int) $dateTime->format('w') + 1) % 7;
        $dayOfYear = $jm <= 6
            ? ($jm - 1) * 31 + ($jd - 1)
            : 186 + ($jm - 7) * 30 + ($jd - 1);
        $isPm = (int) $dateTime->format('G') >= 12;

        $output = '';
        $length = strlen($format);

        for ($i = 0; $i < $length; $i++) {
            $ch = $format[$i];

            if ($ch === '\\') {
                if ($i + 1 >= $length) {
                    $output .= '\\';
                    break;
                }

                $i++;
                $nextByte = ord($format[$i]);
                if ($nextByte < 0x80) {
                    $output .= $format[$i];
                    continue;
                }

                $charLength = self::utf8CharLength($nextByte);
                $output .= substr($format, $i, $charLength);
                $i += $charLength - 1;
                continue;
            }

            if (ord($ch) >= 0x80) {
                $output .= $ch;
                continue;
            }

            $output .= match ($ch) {
                'Y' => self::localizeDigits(sprintf('%04d', $displayYear), $persianDigits),
                'y' => self::localizeDigits(sprintf('%02d', $displayYear % 100), $persianDigits),
                'o' => self::localizeDigits(sprintf('%04d', $displayYear), $persianDigits),
                'm' => self::localizeDigits(sprintf('%02d', $jm), $persianDigits),
                'n' => self::localizeDigits((string) $jm, $persianDigits),
                'd' => self::localizeDigits(sprintf('%02d', $jd), $persianDigits),
                'j' => self::localizeDigits((string) $jd, $persianDigits),
                'F' => LocaleNames::months($locale)[$jm - 1],
                'M' => LocaleNames::shortMonths($locale)[$jm - 1],
                'D' => LocaleNames::shortWeekdays($locale)[$weekday],
                'l' => LocaleNames::weekdays($locale)[$weekday],
                't' => self::localizeDigits((string) CalendarMath::daysInMonth($jy, $jm), $persianDigits),
                'L' => self::localizeDigits(CalendarMath::isLeapYear($jy) ? '1' : '0', $persianDigits),
                'z' => self::localizeDigits((string) $dayOfYear, $persianDigits),
                'W' => self::localizeDigits(
                    sprintf('%02d', self::weekOfYear($jy, $dayOfYear)),
                    $persianDigits,
                ),
                'w',
                'N',
                'g',
                'G',
                'h',
                'H',
                'i',
                's',
                'u',
                'v',
                'B',
                'I',
                'O',
                'P',
                'p',
                'Z' => self::localizeDigits($dateTime->format($ch), $persianDigits),
                'a' => $locale === 'en'
                    ? ($isPm ? 'pm' : 'am')
                    : LocaleNames::amPm($locale)[$isPm ? 1 : 0],
                'A' => $locale === 'en'
                    ? ($isPm ? 'PM' : 'AM')
                    : LocaleNames::amPm($locale)[$isPm ? 1 : 0],
                'S' => $locale === 'en' ? self::ordinalSuffix($jd) : '',
                'e',
                'T',
                'c',
                'r',
                'U',
                'X',
                'x' => $dateTime->format($ch),
                default => $ch,
            };
        }

        return $output;
    }

    private static function localizeDigits(string $value, bool $persianDigits): string
    {
        return $persianDigits ? Digits::toPersian($value) : $value;
    }

    private static function weekOfYear(int $jy, int $dayOfYearZeroBased): int
    {
        [$gy, $gm, $gd] = CalendarMath::toGregorian($jy, 1, 1);
        $firstDayWeekday = self::gregorianWeekdaySaturdayFirst($gy, $gm, $gd);

        return intdiv($dayOfYearZeroBased + $firstDayWeekday, 7) + 1;
    }

    private static function gregorianWeekdaySaturdayFirst(int $gy, int $gm, int $gd): int
    {
        $a = intdiv(14 - $gm, 12);
        $y = $gy + 4800 - $a;
        $m = $gm + 12 * $a - 3;
        $jdn = $gd
            + intdiv(153 * $m + 2, 5)
            + 365 * $y
            + intdiv($y, 4)
            - intdiv($y, 100)
            + intdiv($y, 400)
            - 32045;

        return ($jdn + 2) % 7;
    }

    private static function ordinalSuffix(int $day): string
    {
        $mod100 = $day % 100;
        if ($mod100 >= 11 && $mod100 <= 13) {
            return 'th';
        }

        return match ($day % 10) {
            1 => 'st',
            2 => 'nd',
            3 => 'rd',
            default => 'th',
        };
    }

    private static function utf8CharLength(int $leadingByte): int
    {
        if (($leadingByte & 0xE0) === 0xC0) {
            return 2;
        }

        if (($leadingByte & 0xF0) === 0xE0) {
            return 3;
        }

        if (($leadingByte & 0xF8) === 0xF0) {
            return 4;
        }

        return 1;
    }
}
