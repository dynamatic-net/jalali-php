<?php

declare(strict_types=1);

namespace Dynamatic\Jalali;

/**
 * Pure, zero-extension numeral converter between ASCII, Persian, and Arabic-Indic digits.
 */
final class Digits
{
    /**
     * ASCII (`U+0030..U+0039`) and Arabic-Indic (`U+0660..U+0669`) to Persian (`U+06F0..U+06F9`).
     *
     * @var array<int|string, string>
     */
    private const TO_PERSIAN_MAP = [
        '0' => "\u{06F0}",
        '1' => "\u{06F1}",
        '2' => "\u{06F2}",
        '3' => "\u{06F3}",
        '4' => "\u{06F4}",
        '5' => "\u{06F5}",
        '6' => "\u{06F6}",
        '7' => "\u{06F7}",
        '8' => "\u{06F8}",
        '9' => "\u{06F9}",
        "\u{0660}" => "\u{06F0}",
        "\u{0661}" => "\u{06F1}",
        "\u{0662}" => "\u{06F2}",
        "\u{0663}" => "\u{06F3}",
        "\u{0664}" => "\u{06F4}",
        "\u{0665}" => "\u{06F5}",
        "\u{0666}" => "\u{06F6}",
        "\u{0667}" => "\u{06F7}",
        "\u{0668}" => "\u{06F8}",
        "\u{0669}" => "\u{06F9}",
    ];

    /**
     * ASCII (`U+0030..U+0039`) and Persian (`U+06F0..U+06F9`) to Arabic-Indic (`U+0660..U+0669`).
     *
     * @var array<int|string, string>
     */
    private const TO_ARABIC_INDIC_MAP = [
        '0' => "\u{0660}",
        '1' => "\u{0661}",
        '2' => "\u{0662}",
        '3' => "\u{0663}",
        '4' => "\u{0664}",
        '5' => "\u{0665}",
        '6' => "\u{0666}",
        '7' => "\u{0667}",
        '8' => "\u{0668}",
        '9' => "\u{0669}",
        "\u{06F0}" => "\u{0660}",
        "\u{06F1}" => "\u{0661}",
        "\u{06F2}" => "\u{0662}",
        "\u{06F3}" => "\u{0663}",
        "\u{06F4}" => "\u{0664}",
        "\u{06F5}" => "\u{0665}",
        "\u{06F6}" => "\u{0666}",
        "\u{06F7}" => "\u{0667}",
        "\u{06F8}" => "\u{0668}",
        "\u{06F9}" => "\u{0669}",
    ];

    /**
     * Persian (`U+06F0..U+06F9`) and Arabic-Indic (`U+0660..U+0669`) to ASCII (`U+0030..U+0039`).
     *
     * @var array<string, string>
     */
    private const TO_ASCII_MAP = [
        "\u{06F0}" => '0',
        "\u{06F1}" => '1',
        "\u{06F2}" => '2',
        "\u{06F3}" => '3',
        "\u{06F4}" => '4',
        "\u{06F5}" => '5',
        "\u{06F6}" => '6',
        "\u{06F7}" => '7',
        "\u{06F8}" => '8',
        "\u{06F9}" => '9',
        "\u{0660}" => '0',
        "\u{0661}" => '1',
        "\u{0662}" => '2',
        "\u{0663}" => '3',
        "\u{0664}" => '4',
        "\u{0665}" => '5',
        "\u{0666}" => '6',
        "\u{0667}" => '7',
        "\u{0668}" => '8',
        "\u{0669}" => '9',
    ];

    /**
     * Persian/Arabic-Indic digits and decimal/thousands separators to ASCII.
     *
     * @var array<string, string>
     */
    private const TO_ASCII_WITH_SEPARATORS_MAP = [
        "\u{06F0}" => '0',
        "\u{06F1}" => '1',
        "\u{06F2}" => '2',
        "\u{06F3}" => '3',
        "\u{06F4}" => '4',
        "\u{06F5}" => '5',
        "\u{06F6}" => '6',
        "\u{06F7}" => '7',
        "\u{06F8}" => '8',
        "\u{06F9}" => '9',
        "\u{0660}" => '0',
        "\u{0661}" => '1',
        "\u{0662}" => '2',
        "\u{0663}" => '3',
        "\u{0664}" => '4',
        "\u{0665}" => '5',
        "\u{0666}" => '6',
        "\u{0667}" => '7',
        "\u{0668}" => '8',
        "\u{0669}" => '9',
        "\u{066B}" => '.',
        "\u{066C}" => ',',
    ];

    /**
     * Convert both ASCII (`0-9`) and Arabic-Indic (`٠-٩`) digits to Persian (`۰-۹`).
     *
     * When `$convertSeparators` is `true`, `.` is converted to Arabic decimal
     * separator `٫` (`U+066B`) and `,` is converted to Arabic thousands separator
     * `٬` (`U+066C`) only when flanked on both sides by digits.
     *
     * @throws \InvalidArgumentException When `$convertSeparators` is `true` and input is invalid UTF-8.
     */
    public static function toPersian(string $input, bool $convertSeparators = false): string
    {
        $converted = strtr($input, self::TO_PERSIAN_MAP);

        if (!$convertSeparators) {
            return $converted;
        }

        $withSeparators = preg_replace(
            [
                "/(?<=[\u{06F0}-\u{06F9}])\\.(?=[\u{06F0}-\u{06F9}])/u",
                "/(?<=[\u{06F0}-\u{06F9}]),(?=[\u{06F0}-\u{06F9}])/u",
            ],
            ["\u{066B}", "\u{066C}"],
            $converted,
        );

        if ($withSeparators === null) {
            throw new \InvalidArgumentException('Input string is not valid UTF-8.');
        }

        return $withSeparators;
    }

    /**
     * Convert ASCII (`0-9`) and Persian (`۰-۹`) digits to Arabic-Indic (`٠-٩`).
     *
     * Separators are left untouched.
     */
    public static function toArabicIndic(string $input): string
    {
        return strtr($input, self::TO_ARABIC_INDIC_MAP);
    }

    /**
     * Convert Persian (`۰-۹`) and Arabic-Indic (`٠-٩`) digits to ASCII (`0-9`).
     *
     * When `$convertSeparators` is `true`, `٫` (`U+066B`) is converted to `.`
     * and `٬` (`U+066C`) is converted to `,`.
     */
    public static function toAscii(string $input, bool $convertSeparators = false): string
    {
        return strtr(
            $input,
            $convertSeparators ? self::TO_ASCII_WITH_SEPARATORS_MAP : self::TO_ASCII_MAP,
        );
    }
}
