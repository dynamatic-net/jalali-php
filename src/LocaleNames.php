<?php

declare(strict_types=1);

namespace Dynamatic\Jalali;

/**
 * Regional Solar Hijri month, weekday, and meridiem label packs.
 *
 * Supported canonical locale codes match `@dynamatic/jalali-datepicker`:
 * `fa`, `fa-AF`, `ps`, `ckb`, `tg`, and `en`.
 *
 * All month arrays are 0-indexed (`0..11`). All weekday arrays are 0-indexed
 * and Saturday-first (`0 = Saturday .. 6 = Friday`), matching
 * `JalaliDate::weekday()`.
 */
final class LocaleNames
{
    /**
     * Display-only Kurdish solar year offset (e.g. `1404 + 1321 = 2725`).
     */
    public const KURDISH_YEAR_OFFSET = 1321;

    /**
     * @var array<string, list<string>>
     */
    private const MONTHS = [
        'fa' => [
            'فروردین',
            'اردیبهشت',
            'خرداد',
            'تیر',
            'مرداد',
            'شهریور',
            'مهر',
            'آبان',
            'آذر',
            'دی',
            'بهمن',
            'اسفند',
        ],
        'fa-AF' => [
            'حمل',
            'ثور',
            'جوزا',
            'سرطان',
            'اسد',
            'سنبله',
            'میزان',
            'عقرب',
            'قوس',
            'جدی',
            'دلو',
            'حوت',
        ],
        'ps' => [
            'وری',
            'غویی',
            'غبرګولی',
            'چنګاښ',
            'زمری',
            'وږی',
            'تله',
            'لړم',
            'لیندۍ',
            'مرغومی',
            'سلواغه',
            'کب',
        ],
        'ckb' => [
            'خاکەلێوە',
            'گوڵان',
            'جۆزەردان',
            'پووشپەڕ',
            'گەلاوێژ',
            'خەرمانان',
            'ڕەزبەر',
            'گەڵاڕێزان',
            'سەرماوەز',
            'بەفرانبار',
            'ڕێبەندان',
            'ڕەشەمە',
        ],
        'tg' => [
            'Фарвардин',
            'Урдибиҳишт',
            'Хурдод',
            'Тир',
            'Мурдод',
            'Шаҳривар',
            'Меҳр',
            'Обон',
            'Озар',
            'Дай',
            'Баҳман',
            'Исфанд',
        ],
        'en' => [
            'Farvardin',
            'Ordibehesht',
            'Khordad',
            'Tir',
            'Mordad',
            'Shahrivar',
            'Mehr',
            'Aban',
            'Azar',
            'Dey',
            'Bahman',
            'Esfand',
        ],
    ];

    /**
     * @var array<string, list<string>>
     */
    private const SHORT_MONTHS = [
        'fa' => [
            'فرو',
            'ارد',
            'خرد',
            'تیر',
            'مرد',
            'شهر',
            'مهر',
            'آبا',
            'آذر',
            'دی',
            'بهم',
            'اسف',
        ],
        'fa-AF' => [
            'حمل',
            'ثور',
            'جوز',
            'سرط',
            'اسد',
            'سنب',
            'میز',
            'عقر',
            'قوس',
            'جدی',
            'دلو',
            'حوت',
        ],
        'ps' => [
            'وری',
            'غوی',
            'غبر',
            'چنګ',
            'زمر',
            'وږی',
            'تله',
            'لړم',
            'لین',
            'مرغ',
            'سلو',
            'کب',
        ],
        'ckb' => [
            'خاک',
            'گوڵ',
            'جۆز',
            'پوو',
            'گەل',
            'خەر',
            'ڕەز',
            'گەڵ',
            'سەر',
            'بەف',
            'ڕێب',
            'ڕەش',
        ],
        'tg' => [
            'Фар',
            'Урд',
            'Хур',
            'Тир',
            'Мур',
            'Шаҳ',
            'Меҳ',
            'Обо',
            'Оза',
            'Дай',
            'Баҳ',
            'Исф',
        ],
        'en' => [
            'Far',
            'Ord',
            'Kho',
            'Tir',
            'Mor',
            'Sha',
            'Meh',
            'Aba',
            'Aza',
            'Dey',
            'Bah',
            'Esf',
        ],
    ];

    /**
     * Saturday-first (`0 = Saturday .. 6 = Friday`) full weekday names.
     *
     * @var array<string, list<string>>
     */
    private const WEEKDAYS = [
        'fa' => [
            'شنبه',
            'یکشنبه',
            'دوشنبه',
            'سه‌شنبه',
            'چهارشنبه',
            'پنج‌شنبه',
            'جمعه',
        ],
        'fa-AF' => [
            'شنبه',
            'یکشنبه',
            'دوشنبه',
            'سه‌شنبه',
            'چهارشنبه',
            'پنج‌شنبه',
            'جمعه',
        ],
        'ps' => [
            'شنبه',
            'یکشنبه',
            'دوشنبه',
            'سه‌شنبه',
            'چهارشنبه',
            'پنج‌شنبه',
            'جمعه',
        ],
        'ckb' => [
            'شەممە',
            'یەکشەممە',
            'دووشەممە',
            'سێشەممە',
            'چوارشەممە',
            'پێنجشەممە',
            'هەینی',
        ],
        'tg' => [
            'Шанбе',
            'Якшанбе',
            'Душанбе',
            'Сешанбе',
            'Чоршанбе',
            'Панҷшанбе',
            'Ҷумъа',
        ],
        'en' => [
            'Shanbeh',
            'Yekshanbeh',
            'Doshanbeh',
            'Seshanbeh',
            'Chaharshanbeh',
            'Panjshanbeh',
            'Jomeh',
        ],
    ];

    /**
     * Saturday-first (`0 = Saturday .. 6 = Friday`) abbreviated weekday names.
     *
     * @var array<string, list<string>>
     */
    private const SHORT_WEEKDAYS = [
        'fa' => ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'],
        'fa-AF' => ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'],
        'ps' => ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'],
        'ckb' => ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ه'],
        'tg' => ['Шн', 'Як', 'Дш', 'Сш', 'Чш', 'Пш', 'Ҷм'],
        'en' => ['Sha', 'Yek', 'Dos', 'Ses', 'Cha', 'Pan', 'Jom'],
    ];

    /**
     * Meridiem markers (`0 = AM`, `1 = PM`).
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const AM_PM = [
        'fa' => ['ق.ظ', 'ب.ظ'],
        'fa-AF' => ['ق.ظ', 'ب.ظ'],
        'ps' => ['غ.م', 'غ.و'],
        'ckb' => ['پ.ن', 'د.ن'],
        'tg' => ['п.з', 'б.з'],
        'en' => ['AM', 'PM'],
    ];

    /**
     * Return 0-indexed full Solar Hijri month names (12 items).
     *
     * @return list<string>
     *
     * @throws \InvalidArgumentException When the locale code is unsupported.
     */
    public static function months(string $locale): array
    {
        if (!isset(self::MONTHS[$locale])) {
            throw self::unsupportedLocaleException($locale);
        }

        return self::MONTHS[$locale];
    }

    /**
     * Return 0-indexed abbreviated Solar Hijri month names (12 items).
     *
     * @return list<string>
     *
     * @throws \InvalidArgumentException When the locale code is unsupported.
     */
    public static function shortMonths(string $locale): array
    {
        if (!isset(self::SHORT_MONTHS[$locale])) {
            throw self::unsupportedLocaleException($locale);
        }

        return self::SHORT_MONTHS[$locale];
    }

    /**
     * Return Saturday-first (`0 = Saturday .. 6 = Friday`) full weekday names (7 items).
     *
     * @return list<string>
     *
     * @throws \InvalidArgumentException When the locale code is unsupported.
     */
    public static function weekdays(string $locale): array
    {
        if (!isset(self::WEEKDAYS[$locale])) {
            throw self::unsupportedLocaleException($locale);
        }

        return self::WEEKDAYS[$locale];
    }

    /**
     * Return Saturday-first (`0 = Saturday .. 6 = Friday`) abbreviated weekday names (7 items).
     *
     * @return list<string>
     *
     * @throws \InvalidArgumentException When the locale code is unsupported.
     */
    public static function shortWeekdays(string $locale): array
    {
        if (!isset(self::SHORT_WEEKDAYS[$locale])) {
            throw self::unsupportedLocaleException($locale);
        }

        return self::SHORT_WEEKDAYS[$locale];
    }

    /**
     * Return meridiem labels (`0 = AM`, `1 = PM`).
     *
     * @return array{0: string, 1: string}
     *
     * @throws \InvalidArgumentException When the locale code is unsupported.
     */
    public static function amPm(string $locale): array
    {
        if (!isset(self::AM_PM[$locale])) {
            throw self::unsupportedLocaleException($locale);
        }

        return self::AM_PM[$locale];
    }

    private static function unsupportedLocaleException(string $locale): \InvalidArgumentException
    {
        return new \InvalidArgumentException(
            sprintf(
                'Unsupported locale "%s". Supported locales: %s.',
                $locale,
                implode(', ', array_keys(self::MONTHS)),
            ),
        );
    }
}
