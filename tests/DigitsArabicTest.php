<?php

declare(strict_types=1);

namespace Dynamatic\Jalali\Tests;

use Dynamatic\Jalali\ArabicNormalizer;
use Dynamatic\Jalali\Digits;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DigitsArabicTest extends TestCase
{
    public function testToPersianConvertsAsciiAndArabicIndicDigits(): void
    {
        self::assertSame('۰۱۲۳۴۵۶۷۸۹', Digits::toPersian('0123456789'));
        self::assertSame('۰۱۲۳۴۵۶۷۸۹', Digits::toPersian('٠١٢٣٤٥٦٧٨٩'));
        self::assertSame('۱۴۰۴/۱۲/۲۹', Digits::toPersian('1404/12/٢٩'));
        self::assertSame('۰', Digits::toPersian('0'));
        self::assertSame('', Digits::toPersian(''));
    }

    public function testToPersianSeparatorOptInOnlyAffectsDigitFlankedSeparators(): void
    {
        // Default keeps ASCII "." and "," untouched.
        self::assertSame('۱,۲۳۴.۵۶', Digits::toPersian('1,234.56'));
        self::assertSame('۱,۲۳۴.۵۶', Digits::toPersian('1,234.56', false));

        // Opt-in converts "." -> U+066B and "," -> U+066C only when flanked by digits.
        self::assertSame(
            "۱\u{066C}۲۳۴\u{066B}۵۶",
            Digits::toPersian('1,234.56', true),
        );

        // Non-flanked punctuation stays untouched.
        self::assertSame(
            "سلام, دنیا. ۱۴۰۴\u{066B}۱۲, پایان.",
            Digits::toPersian('سلام, دنیا. 1404.12, پایان.', true),
        );
        self::assertSame('.۵,', Digits::toPersian('.5,', true));
        self::assertSame('۱. ۲, ۳', Digits::toPersian('1. 2, 3', true));
    }

    public function testToPersianWithSeparatorsRejectsInvalidUtf8(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Digits::toPersian("\xFF\xFE", true);
    }

    public function testToArabicIndicConvertsAsciiAndPersianDigits(): void
    {
        self::assertSame('٠١٢٣٤٥٦٧٨٩', Digits::toArabicIndic('0123456789'));
        self::assertSame('٠١٢٣٤٥٦٧٨٩', Digits::toArabicIndic('۰۱۲۳۴۵۶۷۸۹'));
        self::assertSame('١٤٠٤/١٢/٢٩', Digits::toArabicIndic('1404/12/۲۹'));
        // Separators stay untouched.
        self::assertSame('١,٢٣٤.٥٦', Digits::toArabicIndic('1,234.56'));
    }

    public function testToAsciiConvertsPersianAndArabicIndicDigitsAndOptionalSeparators(): void
    {
        self::assertSame('0123456789', Digits::toAscii('۰۱۲۳۴۵۶۷۸۹'));
        self::assertSame('0123456789', Digits::toAscii('٠١٢٣٤٥٦٧٨٩'));
        self::assertSame('1404/12/29', Digits::toAscii('۱۴۰۴/١٢/۲۹'));

        // Separators untouched by default.
        self::assertSame(
            "1\u{066C}234\u{066B}56",
            Digits::toAscii("۱\u{066C}۲۳۴\u{066B}۵۶"),
        );

        // Opt-in converts U+066B -> "." and U+066C -> ",".
        self::assertSame(
            '1,234.56',
            Digits::toAscii("۱\u{066C}۲۳۴\u{066B}۵۶", true),
        );
    }

    public function testArabicNormalizerDefaultMap(): void
    {
        self::assertSame(
            "\u{06CC}\u{06CC}\u{06A9}\u{0647}",
            ArabicNormalizer::normalize("\u{064A}\u{0649}\u{0643}\u{0629}"),
        );

        // Hamza carriers stay untouched by default.
        self::assertSame(
            "\u{0623}\u{0625}\u{0624}",
            ArabicNormalizer::normalize("\u{0623}\u{0625}\u{0624}"),
        );
    }

    public function testArabicNormalizerHamzaOptIn(): void
    {
        self::assertSame(
            "\u{0627}\u{0627}\u{0648}\u{06CC}\u{06A9}\u{0647}",
            ArabicNormalizer::normalize(
                "\u{0623}\u{0625}\u{0624}\u{064A}\u{0643}\u{0629}",
                true,
            ),
        );
    }

    public function testArabicNormalizerPreservesZwnjAndRegionalLetters(): void
    {
        $preserved = "آبادان، مسئول، می‌رود\u{200C}ها، "
            . "\u{0622}\u{0626}\u{200C}"
            . "\u{06CD}\u{06D0}\u{06CE}\u{06D5}\u{06B5}\u{0695}";

        self::assertSame($preserved, ArabicNormalizer::normalize($preserved));
        self::assertSame($preserved, ArabicNormalizer::normalize($preserved, true));
    }
}
