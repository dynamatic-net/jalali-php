<?php

declare(strict_types=1);

namespace Dynamatic\Jalali;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;
use OutOfRangeException;

/**
 * Immutable, timezone-aware Jalali (Solar Hijri / Shamsi) date-time value object
 * backed by PHP's DateTimeImmutable and exact break-table CalendarMath.
 *
 * Supported verified range: 1178-01-01..1633-12-29 SH <-> 1799-03-21..2255-03-20 CE.
 */
final readonly class JalaliDate
{
    private DateTimeImmutable $dateTime;
    private int $year;
    private int $month;
    private int $day;

    /**
     * @throws OutOfRangeException If the converted local Gregorian date is outside 1799-03-21..2255-03-20.
     */
    private function __construct(DateTimeImmutable $dateTime)
    {
        $gy = (int) $dateTime->format('Y');
        $gm = (int) $dateTime->format('n');
        $gd = (int) $dateTime->format('j');

        [$jy, $jm, $jd] = CalendarMath::toJalali($gy, $gm, $gd);

        $this->dateTime = $dateTime;
        $this->year = $jy;
        $this->month = $jm;
        $this->day = $jd;
    }

    /**
     * Returns the current instant as a JalaliDate (defaults to UTC).
     *
     * @throws OutOfRangeException If the converted date is outside supported bounds.
     */
    public static function now(?DateTimeZone $timezone = null): self
    {
        $tz = $timezone ?? new DateTimeZone('UTC');

        return new self(new DateTimeImmutable('now', $tz));
    }

    /**
     * Creates a JalaliDate from a validated Gregorian date and time (microseconds locked to 000000).
     *
     * @throws InvalidArgumentException If the Gregorian date or time is invalid.
     * @throws OutOfRangeException If the Gregorian date is outside 1799-03-21..2255-03-20.
     */
    public static function fromGregorian(
        int $year,
        int $month,
        int $day,
        int $hour = 0,
        int $minute = 0,
        int $second = 0,
        ?DateTimeZone $tz = null,
    ): self {
        CalendarMath::assertValidGregorianDate($year, $month, $day);
        self::assertValidTime($hour, $minute, $second);

        $timezone = $tz ?? new DateTimeZone('UTC');
        $spec = sprintf('%04d-%02d-%02d %02d:%02d:%02d.000000', $year, $month, $day, $hour, $minute, $second);

        return new self(new DateTimeImmutable($spec, $timezone));
    }

    /**
     * Creates a JalaliDate from a validated Jalali date and time (microseconds locked to 000000).
     *
     * @throws OutOfRangeException If the Jalali year is outside 1178..1633.
     * @throws InvalidArgumentException If the Jalali month, day, or time is invalid.
     */
    public static function fromJalali(
        int $year,
        int $month,
        int $day,
        int $hour = 0,
        int $minute = 0,
        int $second = 0,
        ?DateTimeZone $tz = null,
    ): self {
        CalendarMath::assertValidJalaliDate($year, $month, $day);
        self::assertValidTime($hour, $minute, $second);

        [$gy, $gm, $gd] = CalendarMath::toGregorian($year, $month, $day);
        $timezone = $tz ?? new DateTimeZone('UTC');
        $spec = sprintf('%04d-%02d-%02d %02d:%02d:%02d.000000', $gy, $gm, $gd, $hour, $minute, $second);

        return new self(new DateTimeImmutable($spec, $timezone));
    }

    /**
     * Creates a JalaliDate from a Unix timestamp (defaults to UTC).
     *
     * @throws OutOfRangeException If the converted date is outside supported bounds.
     */
    public static function fromTimestamp(int $timestamp, ?DateTimeZone $tz = null): self
    {
        $timezone = $tz ?? new DateTimeZone('UTC');
        $dt = (new DateTimeImmutable('@' . $timestamp))->setTimezone($timezone);

        return new self($dt);
    }

    /**
     * Creates a JalaliDate from any DateTimeInterface, preserving its timezone.
     *
     * @throws OutOfRangeException If the converted date is outside supported bounds.
     */
    public static function fromDateTime(DateTimeInterface $dateTime): self
    {
        return new self(DateTimeImmutable::createFromInterface($dateTime));
    }

    /**
     * Parses an unambiguous year-first Jalali date/time string:
     * YYYY-MM-DD or YYYY/MM/DD (1- or 2-digit month/day), optional time
     * separated by a single space or 'T': HH:MM or HH:MM:SS.
     * Microseconds are locked to 000000.
     *
     * @throws InvalidArgumentException On invalid UTF-8, ambiguous/malformed input, or impossible date/time.
     * @throws OutOfRangeException If the parsed date is outside 1178..1633.
     */
    public static function parse(string $input, ?DateTimeZone $timezone = null): self
    {
        self::assertValidUtf8($input, 'input');

        $clean = trim(ArabicNormalizer::normalize(Digits::toAscii($input)), " \n\r\t\v\x00");
        $matched = preg_match(
            '/^(\d{4})([-\/])(\d{1,2})\2(\d{1,2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?$/u',
            $clean,
            $matches
        );

        if ($matched !== 1) {
            throw new InvalidArgumentException(
                sprintf('Unable to parse Jalali date string "%s".', $input)
            );
        }

        $year = (int) $matches[1];
        $month = (int) $matches[3];
        $day = (int) $matches[4];
        $hour = isset($matches[5]) && $matches[5] !== '' ? (int) $matches[5] : 0;
        $minute = isset($matches[6]) && $matches[6] !== '' ? (int) $matches[6] : 0;
        $second = isset($matches[7]) && $matches[7] !== '' ? (int) $matches[7] : 0;

        return self::fromJalali($year, $month, $day, $hour, $minute, $second, $timezone);
    }

    /**
     * Parses a Jalali date/time string according to a strict linear token format.
     * Supported tokens: Y, m, n, d, j, F, H, G, i, s, and \escaped literals.
     * Missing year, month, or day tokens throw InvalidArgumentException.
     * Microseconds are locked to 000000.
     *
     * @throws InvalidArgumentException On invalid UTF-8, unsupported locale, format mismatch, or impossible date/time.
     * @throws OutOfRangeException If the parsed date is outside 1178..1633.
     */
    public static function fromFormat(
        string $format,
        string $input,
        ?DateTimeZone $timezone = null,
        string $locale = 'fa',
    ): self {
        self::assertValidUtf8($format, 'format');
        self::assertValidUtf8($input, 'input');

        $months = LocaleNames::months($locale);
        $caseInsensitiveMonths = $locale === 'en' || $locale === 'tg';
        $clean = trim(ArabicNormalizer::normalize(Digits::toAscii($input)), " \n\r\t\v\x00");
        $cleanLen = strlen($clean);
        $formatLen = strlen($format);

        $year = null;
        $month = null;
        $day = null;
        $hour = 0;
        $minute = 0;
        $second = 0;

        $fPos = 0;
        $iPos = 0;

        while ($fPos < $formatLen) {
            $ch = $format[$fPos];

            if ($ch === '\\') {
                $fPos++;
                if ($fPos >= $formatLen) {
                    $literal = '\\';
                } else {
                    $charLen = self::utf8SequenceLength(ord($format[$fPos]));
                    $literal = substr($format, $fPos, $charLen);
                    $fPos += $charLen;
                }

                $iPos = self::consumeLiteral($clean, $iPos, $literal, $input, $format);
                continue;
            }

            if (ord($ch) >= 0x80) {
                $charLen = self::utf8SequenceLength(ord($ch));
                $literal = substr($format, $fPos, $charLen);
                $fPos += $charLen;
                $iPos = self::consumeLiteral($clean, $iPos, $literal, $input, $format);
                continue;
            }

            $fPos++;

            switch ($ch) {
                case 'Y':
                    [$year, $iPos] = self::consumeDigits($clean, $iPos, 4, 4, $input, $format);
                    break;
                case 'm':
                    [$month, $iPos] = self::consumeDigits($clean, $iPos, 2, 2, $input, $format);
                    break;
                case 'n':
                    [$month, $iPos] = self::consumeDigits($clean, $iPos, 1, 2, $input, $format);
                    break;
                case 'd':
                    [$day, $iPos] = self::consumeDigits($clean, $iPos, 2, 2, $input, $format);
                    break;
                case 'j':
                    [$day, $iPos] = self::consumeDigits($clean, $iPos, 1, 2, $input, $format);
                    break;
                case 'F':
                    [$month, $iPos] = self::consumeMonthName(
                        $clean,
                        $iPos,
                        $months,
                        $caseInsensitiveMonths,
                        $input,
                        $format
                    );
                    break;
                case 'H':
                    [$hour, $iPos] = self::consumeDigits($clean, $iPos, 2, 2, $input, $format);
                    break;
                case 'G':
                    [$hour, $iPos] = self::consumeDigits($clean, $iPos, 1, 2, $input, $format);
                    break;
                case 'i':
                    [$minute, $iPos] = self::consumeDigits($clean, $iPos, 2, 2, $input, $format);
                    break;
                case 's':
                    [$second, $iPos] = self::consumeDigits($clean, $iPos, 2, 2, $input, $format);
                    break;
                default:
                    $iPos = self::consumeLiteral($clean, $iPos, $ch, $input, $format);
                    break;
            }
        }

        if ($iPos !== $cleanLen) {
            throw new InvalidArgumentException(
                sprintf('Trailing characters in input "%s" for format "%s".', $input, $format)
            );
        }

        if ($year === null || $month === null || $day === null) {
            throw new InvalidArgumentException(
                sprintf('Format "%s" must include year (Y), month (m/n/F), and day (d/j) tokens.', $format)
            );
        }

        return self::fromJalali($year, $month, $day, $hour, $minute, $second, $timezone);
    }

    /**
     * Returns the backing DateTimeImmutable instance.
     */
    public function toDateTimeImmutable(): DateTimeImmutable
    {
        return $this->dateTime;
    }

    /**
     * Returns the timezone of this date-time instance.
     */
    public function timezone(): DateTimeZone
    {
        return $this->dateTime->getTimezone();
    }

    /**
     * Returns a new JalaliDate representing the same instant in the given timezone.
     *
     * @throws OutOfRangeException If the converted local date falls outside 1799-03-21..2255-03-20.
     */
    public function withTimezone(DateTimeZone $timezone): self
    {
        return new self($this->dateTime->setTimezone($timezone));
    }

    /**
     * Formats the date using FormatTokenizer (and PersianFormatNormalizer when enabled).
     *
     * @throws InvalidArgumentException If the format string contains invalid UTF-8.
     */
    public function format(string $format, ?FormatOptions $options = null): string
    {
        $resolved = $options ?? new FormatOptions();
        $effectiveFormat = $resolved->normalizeOrder
            ? PersianFormatNormalizer::normalize($format)
            : $format;

        return FormatTokenizer::format(
            $this->dateTime,
            $this->year,
            $this->month,
            $this->day,
            $effectiveFormat,
            $resolved
        );
    }

    /**
     * Returns whether this date's Jalali year is a leap year.
     */
    public function isLeapYear(): bool
    {
        return CalendarMath::isLeapYear($this->year);
    }

    /**
     * Returns the number of days in this date's Jalali month.
     */
    public function daysInMonth(): int
    {
        return CalendarMath::daysInMonth($this->year, $this->month);
    }

    /**
     * Returns the difference between this date and another JalaliDate.
     */
    public function diff(self $other, bool $absolute = false): DateInterval
    {
        return $this->dateTime->diff($other->dateTime, $absolute);
    }

    /**
     * Returns the astronomical Jalali year (1178..1633, never Kurdish-shifted).
     */
    public function year(): int
    {
        return $this->year;
    }

    /**
     * Returns the Jalali month (1..12).
     */
    public function month(): int
    {
        return $this->month;
    }

    /**
     * Returns the Jalali day of month (1..31).
     */
    public function day(): int
    {
        return $this->day;
    }

    /**
     * Returns the hour (0..23).
     */
    public function hour(): int
    {
        return (int) $this->dateTime->format('G');
    }

    /**
     * Returns the minute (0..59).
     */
    public function minute(): int
    {
        return (int) $this->dateTime->format('i');
    }

    /**
     * Returns the second (0..59).
     */
    public function second(): int
    {
        return (int) $this->dateTime->format('s');
    }

    /**
     * Returns the Saturday-first weekday index (0 = Saturday .. 6 = Friday),
     * matching LocaleNames. Contrast with PHP's 'w' token where 0 = Sunday .. 6 = Saturday.
     */
    public function weekday(): int
    {
        return (((int) $this->dateTime->format('w')) + 1) % 7;
    }

    /**
     * Returns the 1-based Jalali day of year (1..366).
     * Contrast with PHP's 'z' token where the day of year is 0-based (0..365).
     */
    public function dayOfYear(): int
    {
        $offset = $this->month <= 6
            ? ($this->month - 1) * 31
            : 186 + ($this->month - 7) * 30;

        return $offset + $this->day;
    }

    /**
     * Returns the Unix timestamp for this instant.
     */
    public function timestamp(): int
    {
        return $this->dateTime->getTimestamp();
    }

    /**
     * Adds or subtracts calendar days while preserving time-of-day and timezone.
     * Operates on calendar dates rather than +86400 seconds so DST transitions
     * never shift the wall-clock time.
     *
     * @throws OutOfRangeException If the resulting date falls outside supported bounds.
     */
    public function addDays(int $days): self
    {
        $maxSpan = CalendarMath::MAX_JDN - CalendarMath::MIN_JDN;
        if ($days < -$maxSpan || $days > $maxSpan) {
            throw new OutOfRangeException(
                sprintf(
                    'Day offset %d exceeds supported calendar span (%s..%s).',
                    $days,
                    CalendarMath::MIN_GREGORIAN_DATE,
                    CalendarMath::MAX_GREGORIAN_DATE
                )
            );
        }

        $gy = (int) $this->dateTime->format('Y');
        $gm = (int) $this->dateTime->format('n');
        $gd = (int) $this->dateTime->format('j');

        return new self($this->dateTime->setDate($gy, $gm, $gd + $days));
    }

    /**
     * Adds or subtracts Jalali months using deterministic end-of-month clamping
     * (never rolls over into the next month), preserving time-of-day and timezone.
     *
     * @throws OutOfRangeException If the target year falls outside 1178..1633.
     */
    public function addMonths(int $months): self
    {
        $maxMonths = (CalendarMath::MAX_JALALI_YEAR - CalendarMath::MIN_JALALI_YEAR + 1) * 12;
        if ($months < -$maxMonths || $months > $maxMonths) {
            throw new OutOfRangeException(
                sprintf(
                    'Month offset %d exceeds supported range (%d..%d).',
                    $months,
                    CalendarMath::MIN_JALALI_YEAR,
                    CalendarMath::MAX_JALALI_YEAR
                )
            );
        }

        $totalMonths = ($this->year * 12) + ($this->month - 1) + $months;
        $targetYear = intdiv($totalMonths, 12);
        $targetMonth = ($totalMonths % 12) + 1;
        if ($targetMonth <= 0) {
            $targetYear -= 1;
            $targetMonth += 12;
        }

        if ($targetYear < CalendarMath::MIN_JALALI_YEAR || $targetYear > CalendarMath::MAX_JALALI_YEAR) {
            throw new OutOfRangeException(
                sprintf(
                    'Resulting Jalali year %d is out of supported range (%d..%d).',
                    $targetYear,
                    CalendarMath::MIN_JALALI_YEAR,
                    CalendarMath::MAX_JALALI_YEAR
                )
            );
        }

        $targetDay = min($this->day, CalendarMath::daysInMonth($targetYear, $targetMonth));
        [$gy, $gm, $gd] = CalendarMath::toGregorian($targetYear, $targetMonth, $targetDay);

        return new self($this->dateTime->setDate($gy, $gm, $gd));
    }

    /**
     * Adds or subtracts Jalali years using deterministic end-of-month clamping
     * (e.g., 1403/12/30 + 1 year -> 1404/12/29), preserving time-of-day and timezone.
     *
     * @throws OutOfRangeException If the target year falls outside 1178..1633.
     */
    public function addYears(int $years): self
    {
        $minDelta = CalendarMath::MIN_JALALI_YEAR - $this->year;
        $maxDelta = CalendarMath::MAX_JALALI_YEAR - $this->year;
        if ($years < $minDelta || $years > $maxDelta) {
            throw new OutOfRangeException(
                sprintf(
                    'Year offset %d moves Jalali year %d outside supported range (%d..%d).',
                    $years,
                    $this->year,
                    CalendarMath::MIN_JALALI_YEAR,
                    CalendarMath::MAX_JALALI_YEAR
                )
            );
        }

        $targetYear = $this->year + $years;
        $targetDay = min($this->day, CalendarMath::daysInMonth($targetYear, $this->month));
        [$gy, $gm, $gd] = CalendarMath::toGregorian($targetYear, $this->month, $targetDay);

        return new self($this->dateTime->setDate($gy, $gm, $gd));
    }

    /**
     * Returns a copy set to 00:00:00.000000 on the same Jalali date.
     */
    public function startOfDay(): self
    {
        return new self($this->dateTime->setTime(0, 0, 0, 0));
    }

    /**
     * Returns a copy set to 23:59:59.999999 on the same Jalali date.
     */
    public function endOfDay(): self
    {
        return new self($this->dateTime->setTime(23, 59, 59, 999999));
    }

    /**
     * Returns a copy set to day 1 of the current Jalali month at 00:00:00.000000.
     */
    public function startOfMonth(): self
    {
        [$gy, $gm, $gd] = CalendarMath::toGregorian($this->year, $this->month, 1);

        return new self($this->dateTime->setDate($gy, $gm, $gd)->setTime(0, 0, 0, 0));
    }

    /**
     * Returns a copy set to the last day of the current Jalali month at 23:59:59.999999.
     */
    public function endOfMonth(): self
    {
        $lastDay = CalendarMath::daysInMonth($this->year, $this->month);
        [$gy, $gm, $gd] = CalendarMath::toGregorian($this->year, $this->month, $lastDay);

        return new self($this->dateTime->setDate($gy, $gm, $gd)->setTime(23, 59, 59, 999999));
    }

    /**
     * Returns a copy set to 01/01 of the current Jalali year at 00:00:00.000000.
     */
    public function startOfYear(): self
    {
        [$gy, $gm, $gd] = CalendarMath::toGregorian($this->year, 1, 1);

        return new self($this->dateTime->setDate($gy, $gm, $gd)->setTime(0, 0, 0, 0));
    }

    /**
     * Returns a copy set to 12/29 or 12/30 of the current Jalali year at 23:59:59.999999.
     */
    public function endOfYear(): self
    {
        $lastDay = CalendarMath::daysInMonth($this->year, 12);
        [$gy, $gm, $gd] = CalendarMath::toGregorian($this->year, 12, $lastDay);

        return new self($this->dateTime->setDate($gy, $gm, $gd)->setTime(23, 59, 59, 999999));
    }

    /**
     * Validates hour, minute, and second ranges strictly (zero silent rollover).
     *
     * @throws InvalidArgumentException If any time component is out of range.
     */
    private static function assertValidTime(int $hour, int $minute, int $second): void
    {
        if ($hour < 0 || $hour > 23) {
            throw new InvalidArgumentException(
                sprintf('Hour %d is invalid; expected 0..23.', $hour)
            );
        }

        if ($minute < 0 || $minute > 59) {
            throw new InvalidArgumentException(
                sprintf('Minute %d is invalid; expected 0..59.', $minute)
            );
        }

        if ($second < 0 || $second > 59) {
            throw new InvalidArgumentException(
                sprintf('Second %d is invalid; expected 0..59.', $second)
            );
        }
    }

    /**
     * Ensures a string is valid UTF-8.
     *
     * @throws InvalidArgumentException On malformed UTF-8 or PCRE error.
     */
    private static function assertValidUtf8(string $value, string $label): void
    {
        if (preg_match('//u', $value) !== 1) {
            throw new InvalidArgumentException(
                sprintf('The %s string is not valid UTF-8.', $label)
            );
        }
    }

    /**
     * Returns the byte length of a UTF-8 sequence from its leading byte.
     */
    private static function utf8SequenceLength(int $leadByte): int
    {
        if ($leadByte >= 0xF0) {
            return 4;
        }
        if ($leadByte >= 0xE0) {
            return 3;
        }
        if ($leadByte >= 0xC0) {
            return 2;
        }

        return 1;
    }

    /**
     * Consumes an exact literal byte sequence at offset $pos.
     *
     * @throws InvalidArgumentException If the literal does not match.
     */
    private static function consumeLiteral(
        string $clean,
        int $pos,
        string $literal,
        string $rawInput,
        string $rawFormat,
    ): int {
        $len = strlen($literal);
        if ($pos + $len > strlen($clean) || substr_compare($clean, $literal, $pos, $len) !== 0) {
            throw new InvalidArgumentException(
                sprintf('Input "%s" does not match format "%s" at offset %d.', $rawInput, $rawFormat, $pos)
            );
        }

        return $pos + $len;
    }

    /**
     * Consumes between $minDigits and $maxDigits ASCII digits at offset $pos.
     *
     * @return array{0: int, 1: int} [parsedValue, newOffset]
     *
     * @throws InvalidArgumentException If fewer than $minDigits digits are present.
     */
    private static function consumeDigits(
        string $clean,
        int $pos,
        int $minDigits,
        int $maxDigits,
        string $rawInput,
        string $rawFormat,
    ): array {
        $len = strlen($clean);
        $count = 0;

        while ($count < $maxDigits && ($pos + $count) < $len) {
            $ord = ord($clean[$pos + $count]);
            if ($ord < 0x30 || $ord > 0x39) {
                break;
            }
            $count++;
        }

        if ($count < $minDigits) {
            throw new InvalidArgumentException(
                sprintf('Input "%s" does not match format "%s" at offset %d.', $rawInput, $rawFormat, $pos)
            );
        }

        return [(int) substr($clean, $pos, $count), $pos + $count];
    }

    /**
     * Consumes a localized full month name at offset $pos.
     *
     * @param list<string> $months
     *
     * @return array{0: int, 1: int} [monthNumber (1..12), newOffset]
     *
     * @throws InvalidArgumentException If no localized month name matches.
     */
    private static function consumeMonthName(
        string $clean,
        int $pos,
        array $months,
        bool $caseInsensitive,
        string $rawInput,
        string $rawFormat,
    ): array {
        /** @var list<array{0: int, 1: string}> $candidates */
        $candidates = [];
        foreach ($months as $index => $name) {
            $candidates[] = [
                $index + 1,
                $caseInsensitive ? $name : ArabicNormalizer::normalize($name),
            ];
        }

        usort(
            $candidates,
            static fn (array $a, array $b): int => strlen($b[1]) <=> strlen($a[1])
        );

        foreach ($candidates as [$monthNum, $candidate]) {
            if ($caseInsensitive) {
                $pattern = '/\G' . preg_quote($candidate, '/') . '/iu';
                $matched = preg_match($pattern, $clean, $m, 0, $pos);
                if ($matched === 1) {
                    return [$monthNum, $pos + strlen($m[0])];
                }
            } else {
                $candidateLen = strlen($candidate);
                if (
                    $pos + $candidateLen <= strlen($clean)
                    && substr_compare($clean, $candidate, $pos, $candidateLen) === 0
                ) {
                    return [$monthNum, $pos + $candidateLen];
                }
            }
        }

        throw new InvalidArgumentException(
            sprintf('Unable to match month name in "%s" for format "%s" at offset %d.', $rawInput, $rawFormat, $pos)
        );
    }
}
