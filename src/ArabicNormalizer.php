<?php

declare(strict_types=1);

namespace Dynamatic\Jalali;

/**
 * ZWNJ-safe Arabic-to-Persian letter normalizer backed by O(n) `strtr()`.
 *
 * Explicitly preserves `آ` (`U+0622`), `ئ` (`U+0626`), ZWNJ (`U+200C`), and
 * valid regional Persian/Pashto/Kurdish letters (`ۍ`, `ې`, `ێ`, `ە`, `ڵ`, `ڕ`).
 */
final class ArabicNormalizer
{
    /**
     * Always-applied Arabic-to-Persian character substitutions.
     *
     * @var array<string, string>
     */
    private const DEFAULT_MAP = [
        "\u{064A}" => "\u{06CC}", // ي -> ی
        "\u{0649}" => "\u{06CC}", // ى -> ی
        "\u{0643}" => "\u{06A9}", // ك -> ک
        "\u{0629}" => "\u{0647}", // ة -> ه
    ];

    /**
     * Default substitutions plus optional hamza-carrier normalization.
     *
     * @var array<string, string>
     */
    private const HAMZA_MAP = [
        "\u{064A}" => "\u{06CC}", // ي -> ی
        "\u{0649}" => "\u{06CC}", // ى -> ی
        "\u{0643}" => "\u{06A9}", // ك -> ک
        "\u{0629}" => "\u{0647}", // ة -> ه
        "\u{0623}" => "\u{0627}", // أ -> ا
        "\u{0625}" => "\u{0627}", // إ -> ا
        "\u{0624}" => "\u{0648}", // ؤ -> و
    ];

    /**
     * Normalize common Arabic keyboard variants to canonical Persian letters.
     *
     * When `$normalizeHamza` is `true`, additionally maps `أ` (`U+0623`) and
     * `إ` (`U+0625`) to `ا` (`U+0627`), and `ؤ` (`U+0624`) to `و` (`U+0648`).
     */
    public static function normalize(string $input, bool $normalizeHamza = false): string
    {
        return strtr($input, $normalizeHamza ? self::HAMZA_MAP : self::DEFAULT_MAP);
    }
}
