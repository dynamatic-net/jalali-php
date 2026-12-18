<?php

declare(strict_types=1);

namespace Dynamatic\Jalali;

/**
 * Escape-aware Persian word-order normalizer for PHP `date()` format strings.
 *
 * Runs before `FormatTokenizer` when `FormatOptions::$normalizeOrder` is enabled.
 * Preserves `\escaped` literals (including multibyte UTF-8 escapes), `\\a` / `\\\a`
 * backslash parity, yearless formats, and ISO/RFC machine formats.
 */
final class PersianFormatNormalizer
{
    /**
     * Exact machine/ISO/RFC formats returned untouched.
     *
     * @var array<string, true>
     */
    private const PASSTHROUGH_FORMATS = [
        'c' => true,
        'r' => true,
        'U' => true,
        'Y-m-d' => true,
        'Y-m-d\TH:i:sP' => true,
        'Y-m-d\TH:i:s.vP' => true,
        'D, d M Y H:i:s O' => true,
    ];

    /**
     * Supported numeric date separators.
     *
     * @var list<string>
     */
    private const SEPARATORS = ['/', '-', '.'];

    /**
     * @var list<string>
     */
    private const MONTH_NAME_TOKENS = ['F', 'M'];

    /**
     * @var list<string>
     */
    private const DAY_NUMBER_TOKENS = ['j', 'd'];

    /**
     * Normalize Western date-token ordering into Persian day-month-year or year-month-day order.
     *
     * @throws \InvalidArgumentException When `$format` is not valid UTF-8.
     */
    public static function normalize(string $format): string
    {
        if (preg_match('//u', $format) !== 1) {
            throw new \InvalidArgumentException('Format string is not valid UTF-8.');
        }

        if ($format === '') {
            return '';
        }

        if (isset(self::PASSTHROUGH_FORMATS[$format]) || str_starts_with($format, 'Y-m-d\T')) {
            return $format;
        }

        $tokens = self::tokenize($format);
        $tokens = self::stripUnescapedOrdinals($tokens);

        $count = count($tokens);
        $output = '';
        $i = 0;

        while ($i < $count) {
            // l, F j, Y | l, F d, Y | l, M j, Y | l, M d, Y -> l، {day} {month} Y
            if (
                $i + 8 < $count
                && self::isUnescaped($tokens, $i, 'l')
                && self::isUnescaped($tokens, $i + 1, ',')
                && self::isUnescaped($tokens, $i + 2, ' ')
                && self::isUnescapedIn($tokens, $i + 3, self::MONTH_NAME_TOKENS)
                && self::isUnescaped($tokens, $i + 4, ' ')
                && self::isUnescapedIn($tokens, $i + 5, self::DAY_NUMBER_TOKENS)
                && self::isUnescaped($tokens, $i + 6, ',')
                && self::isUnescaped($tokens, $i + 7, ' ')
                && self::isUnescaped($tokens, $i + 8, 'Y')
            ) {
                $output .= "l\u{060C} " . $tokens[$i + 5]['text'] . ' ' . $tokens[$i + 3]['text'] . ' Y';
                $i += 9;
                continue;
            }

            // F j, Y | F d, Y | M j, Y | M d, Y -> {day} {month} Y
            if (
                $i + 5 < $count
                && self::isUnescapedIn($tokens, $i, self::MONTH_NAME_TOKENS)
                && self::isUnescaped($tokens, $i + 1, ' ')
                && self::isUnescapedIn($tokens, $i + 2, self::DAY_NUMBER_TOKENS)
                && self::isUnescaped($tokens, $i + 3, ',')
                && self::isUnescaped($tokens, $i + 4, ' ')
                && self::isUnescaped($tokens, $i + 5, 'Y')
            ) {
                $output .= $tokens[$i + 2]['text'] . ' ' . $tokens[$i]['text'] . ' Y';
                $i += 6;
                continue;
            }

            // Yearless: F j | F d | M j | M d -> {day} {month} (never appends Y)
            if (
                $i + 2 < $count
                && self::isUnescapedIn($tokens, $i, self::MONTH_NAME_TOKENS)
                && self::isUnescaped($tokens, $i + 1, ' ')
                && self::isUnescapedIn($tokens, $i + 2, self::DAY_NUMBER_TOKENS)
                && (
                    $i + 3 === $count
                    || (
                        !$tokens[$i + 3]['escaped']
                        && in_array($tokens[$i + 3]['text'], [' ', ',', '-', '/', '.'], true)
                    )
                )
            ) {
                $output .= $tokens[$i + 2]['text'] . ' ' . $tokens[$i]['text'];
                $i += 3;
                continue;
            }

            // d/m/Y & m/d/Y (separators /, -, .) -> Y{sep}m{sep}d
            if (
                $i + 4 < $count
                && self::isUnescapedIn($tokens, $i + 1, self::SEPARATORS)
                && self::isUnescaped($tokens, $i + 3, $tokens[$i + 1]['text'])
                && self::isUnescaped($tokens, $i + 4, 'Y')
                && (
                    (self::isUnescaped($tokens, $i, 'd') && self::isUnescaped($tokens, $i + 2, 'm'))
                    || (self::isUnescaped($tokens, $i, 'm') && self::isUnescaped($tokens, $i + 2, 'd'))
                )
            ) {
                $sep = $tokens[$i + 1]['text'];
                $output .= 'Y' . $sep . 'm' . $sep . 'd';
                $i += 5;
                continue;
            }

            // j/n/Y & n/j/Y (separators /, -, .) -> Y{sep}n{sep}j
            if (
                $i + 4 < $count
                && self::isUnescapedIn($tokens, $i + 1, self::SEPARATORS)
                && self::isUnescaped($tokens, $i + 3, $tokens[$i + 1]['text'])
                && self::isUnescaped($tokens, $i + 4, 'Y')
                && (
                    (self::isUnescaped($tokens, $i, 'j') && self::isUnescaped($tokens, $i + 2, 'n'))
                    || (self::isUnescaped($tokens, $i, 'n') && self::isUnescaped($tokens, $i + 2, 'j'))
                )
            ) {
                $sep = $tokens[$i + 1]['text'];
                $output .= 'Y' . $sep . 'n' . $sep . 'j';
                $i += 5;
                continue;
            }

            // m/Y (separators /, -, .) -> Y{sep}m
            if (
                $i + 2 < $count
                && ($i === 0 || !self::isUnescapedIn($tokens, $i - 1, self::SEPARATORS))
                && self::isUnescaped($tokens, $i, 'm')
                && self::isUnescapedIn($tokens, $i + 1, self::SEPARATORS)
                && self::isUnescaped($tokens, $i + 2, 'Y')
            ) {
                $output .= 'Y' . $tokens[$i + 1]['text'] . 'm';
                $i += 3;
                continue;
            }

            $output .= $tokens[$i]['text'];
            $i++;
        }

        return $output;
    }

    /**
     * Split a validated UTF-8 format string into escape-aware atoms in O(n).
     *
     * @return list<array{text: string, escaped: bool}>
     */
    private static function tokenize(string $format): array
    {
        $length = strlen($format);
        $tokens = [];
        $i = 0;

        while ($i < $length) {
            $byte = $format[$i];

            if ($byte === '\\') {
                if ($i + 1 < $length) {
                    $charLength = self::utf8CharLength(ord($format[$i + 1]));
                    $tokens[] = [
                        'text' => substr($format, $i, 1 + $charLength),
                        'escaped' => true,
                    ];
                    $i += 1 + $charLength;
                } else {
                    $tokens[] = [
                        'text' => '\\',
                        'escaped' => true,
                    ];
                    $i++;
                }
                continue;
            }

            $charLength = self::utf8CharLength(ord($byte));
            $tokens[] = [
                'text' => substr($format, $i, $charLength),
                'escaped' => false,
            ];
            $i += $charLength;
        }

        return $tokens;
    }

    /**
     * Remove unescaped ordinal suffix tokens (`S`) and collapse duplicate unescaped spaces created by removal.
     *
     * @param list<array{text: string, escaped: bool}> $tokens
     *
     * @return list<array{text: string, escaped: bool}>
     */
    private static function stripUnescapedOrdinals(array $tokens): array
    {
        $result = [];
        $removed = false;

        foreach ($tokens as $token) {
            if (!$token['escaped'] && $token['text'] === 'S') {
                $removed = true;
                continue;
            }

            if (
                $removed
                && !$token['escaped']
                && $token['text'] === ' '
                && $result !== []
                && !$result[count($result) - 1]['escaped']
                && $result[count($result) - 1]['text'] === ' '
            ) {
                $removed = false;
                continue;
            }

            $result[] = $token;
            $removed = false;
        }

        return $result;
    }

    private static function utf8CharLength(int $leadByte): int
    {
        if ($leadByte < 0x80) {
            return 1;
        }

        if ($leadByte >= 0xF0) {
            return 4;
        }

        if ($leadByte >= 0xE0) {
            return 3;
        }

        return 2;
    }

    /**
     * @param list<array{text: string, escaped: bool}> $tokens
     */
    private static function isUnescaped(array $tokens, int $index, string $expected): bool
    {
        return !$tokens[$index]['escaped'] && $tokens[$index]['text'] === $expected;
    }

    /**
     * @param list<array{text: string, escaped: bool}> $tokens
     * @param list<string> $allowed
     */
    private static function isUnescapedIn(array $tokens, int $index, array $allowed): bool
    {
        return !$tokens[$index]['escaped'] && in_array($tokens[$index]['text'], $allowed, true);
    }
}
