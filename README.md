<div align="center">

# dynamatic/jalali

**Zero-dependency, immutable PHP engine for Jalali (Solar Hijri / Shamsi) dates.**

Convert dates accurately across `1178–1633` SH, format output in six regional locales, parse strict user input, and perform DST-safe calendar math without `ext-mbstring` or external packages.

[![PHP >=8.2](https://badgen.net/badge/PHP/%3E%3D8.2/4F5B93)](https://www.php.net/)
[![Packagist Version](https://badgen.net/packagist/v/dynamatic/jalali)](https://packagist.org/packages/dynamatic/jalali)
[![Zero Dependencies](https://badgen.net/badge/Dependencies/Zero/0F766E)](composer.json)
[![Range 1178-1633 SH](https://badgen.net/badge/Range/1178-1633%20SH/111317)](#supported-range--exceptions)
[![MIT License](https://badgen.net/badge/License/MIT/646B78)](LICENSE)
[![CI](https://github.com/dynamatic-net/jalali-php/actions/workflows/ci.yml/badge.svg)](https://github.com/dynamatic-net/jalali-php/actions/workflows/ci.yml)

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="https://github.com/user-attachments/assets/cc9702b6-646c-4646-bc4f-ba83e3abf8e4">
  <source media="(prefers-color-scheme: light)" srcset="https://github.com/user-attachments/assets/4e2ded2d-f76e-4e1f-be66-8ef6a72b03ed">
  <img alt="dynamatic/jalali — Immutable, zero-dependency Jalali calendar engine for PHP" src="https://github.com/user-attachments/assets/cc9702b6-646c-4646-bc4f-ba83e3abf8e4" width="100%">
</picture>

</div>

---

## Why dynamatic/jalali

Many PHP Jalali libraries rely on permissive regex parsers, silently roll invalid dates forward (`1404/12/30` turning into `1405/01/01`), depend on server-global timezones or `ext-mbstring`, or pull in full framework packages just to format a date.

`dynamatic/jalali` is written in strict-typed PHP `>= 8.2` (`declare(strict_types=1);`) using a single verified break-table algorithm across `166,550` consecutive days, immutable `DateTimeImmutable` backing defaulting to `UTC`, and pure `strtr()` / PCRE `/u` text handling.

---

## Key Features

- **Exact Break-Table Math:** Bijective conversion, leap-year checks, and month lengths across `1178-01-01..1633-12-29` SH (`1799-03-21..2255-03-20` CE) with zero round-trip mismatches.
- **Immutable `JalaliDate`:** `final readonly` wrapper around `DateTimeImmutable` (`UTC` default), with direct `DateTimeInterface` interop for Laravel Eloquent and Carbon.
- **Six Regional Locales:** Built-in month, weekday, and AM/PM tables for Persian (`fa`), Dari (`fa-AF`), Pashto (`ps`), Kurdish Sorani (`ckb`, optional `+1321` year display shift), Tajik Cyrillic (`tg`), and English (`en`).
- **Escape-Aware Formatting:** Byte-level UTF-8-safe tokenizer supporting PHP date tokens, Saturday-first week numbers (`W`/`o`), unlocalized ISO/RFC pass-through, and optional Persian word-order normalization (`F j, Y` → `j F Y`).
- **Strict Parsing & Validation:** ReDoS-free `parse()` and linear `fromFormat()` normalize Persian/Arabic digits and Arabic keyboard variants, lock microseconds to `000000`, and throw on impossible dates instead of rolling over.
- **DST-Safe Arithmetic:** Calendar-day `addDays()` preserves wall-clock time across DST transitions; `addMonths()` and `addYears()` clamp to the target month's last valid day.
- **Digits & ZWNJ-Safe Cleanup:** O(n) numeral conversion (`fa`/`ar`/`ASCII`, opt-in separator mapping) and Arabic→Persian letter normalization that preserves `آ`, `ئ`, ZWNJ (`U+200C`), and regional characters.

---

## Quick Start

Requires PHP `>= 8.2` (tested on `8.2`–`8.6`). No runtime dependencies or `ext-mbstring` needed.

### Option 1: Standalone ZIP (No Composer)

Download [`jalali-php.zip`](https://github.com/dynamatic-net/jalali-php/releases/latest/download/jalali-php.zip) from the latest GitHub Release, extract the `jalali/` folder into your project, and include `autoload.php`:

```php
<?php

require_once __DIR__ . '/jalali/autoload.php';

use Dynamatic\Jalali\JalaliDate;

echo JalaliDate::now()->format('Y/m/d H:i');
```

> The standalone archive contains only `jalali/autoload.php`, `jalali/LICENSE`, and the 8 PHP class files — no `src/` nesting or dev files.

### Option 2: Composer / Packagist

```bash
composer require dynamatic/jalali
```

### Basic Example

```php
<?php

use DateTimeZone;
use Dynamatic\Jalali\CalendarMath;
use Dynamatic\Jalali\FormatOptions;
use Dynamatic\Jalali\JalaliDate;

// Convert Gregorian -> Jalali
$nowruz = JalaliDate::fromGregorian(2025, 3, 21, 14, 30, 0, new DateTimeZone('Asia/Tehran'));
echo $nowruz->format('Y/m/d H:i'); // 1404/01/01 14:30

// Display in natural Persian with Persian digits
$fa = new FormatOptions(locale: 'fa', persianDigits: true, normalizeOrder: true);
echo $nowruz->format('l, F j, Y', $fa); // جمعه، ۱ فروردین ۱۴۰۴

// Parse user input (handles Persian/Arabic digits and Arabic ي/ك variants)
$parsed = JalaliDate::parse('۱۴۰۴/۱۲/۲۹ ۱۴:۰۵');
echo $parsed->toDateTimeImmutable()->format('Y-m-d H:i'); // 2026-03-20 14:05

// Raw [year, month, day] conversion without object allocation
[$jy, $jm, $jd] = CalendarMath::toJalali(2025, 3, 21); // [1404, 1, 1]
```

---

## Common Use Cases

| What You Need to Do | Recommended API |
| :--- | :--- |
| Convert database timestamps, Eloquent/Carbon dates, or API payloads | `JalaliDate::fromDateTime()`, `fromTimestamp()`, `toDateTimeImmutable()` |
| Display localized dates with Persian digits and natural word order | `$date->format($pattern, new FormatOptions(...))` |
| Validate and parse user-typed Shamsi dates from forms | `JalaliDate::parse()` / `JalaliDate::fromFormat()` |
| Compute billing periods, renewals, or day boundaries safely | `addDays()`, `addMonths()`, `addYears()`, `startOf*()`, `endOf*()` |
| Run high-throughput pure date conversions or leap checks | `CalendarMath::toJalali()`, `toGregorian()`, `isLeapYear()` |
| Normalize Arabic keyboard characters or convert digit scripts | `ArabicNormalizer::normalize()`, `Digits::toPersian()` / `toAscii()` |

---

## Usage Guide

### Dates, Timezones & Framework Interop

```php
use DateTimeZone;
use Dynamatic\Jalali\JalaliDate;

$tehran = new DateTimeZone('Asia/Tehran');

$now   = JalaliDate::now($tehran);
$date  = JalaliDate::fromJalali(1404, 1, 1, 14, 30, 0, $tehran);
$fromT = JalaliDate::fromTimestamp(1742554800, $tehran);

// Laravel Eloquent / Carbon / any DateTimeInterface
$fromModel = JalaliDate::fromDateTime($model->created_at);
$asPhpDate = $fromModel->toDateTimeImmutable();

$date->weekday();                                              // 6 (0 = Saturday .. 6 = Friday)
$date->dayOfYear();                                            // 1 (1..366)
$date->withTimezone(new DateTimeZone('UTC'))->format('H:i');   // "11:00"
$date->diff($date->addDays(5))->days;                          // 5
```

### Formatting & Word-Order Normalization

```php
use Dynamatic\Jalali\FormatOptions;
use Dynamatic\Jalali\JalaliDate;

$date = JalaliDate::fromJalali(1404, 1, 1, 14, 30, 0);

// Default: locale 'fa', ASCII digits, original token order
$date->format('l, F j, Y'); // "جمعه, فروردین 1, 1404"

// Persian names + Persian digits + natural word order
$fa = new FormatOptions(locale: 'fa', persianDigits: true, normalizeOrder: true);
$date->format('l, F j, Y \a\t H:i', $fa); // "جمعه، ۱ فروردین ۱۴۰۴ at ۱۴:۳۰"

// Optional display-only +1321 year shift for Kurdish Sorani
$ckb = new FormatOptions(locale: 'ckb', kurdishOffset: true);
$date->format('Y F j', $ckb); // "2725 خاکەلێوە 1"
$date->year();                // 1404 (internal year is unchanged)
```

> [!NOTE]
> With `normalizeOrder: true`, Western patterns like `F j, Y` → `j F Y`, `d/m/Y` → `Y/m/d`, and `l, F j, Y` → `l، j F Y` are reordered automatically. Escaped literals (including multibyte UTF-8 escapes such as `\س\ا\ع\ت`), yearless patterns (`j M`), and ISO/RFC formats (`c`, `r`, `U`, `Y-m-d`, `Y-m-d\TH:i:sP`) are preserved verbatim.

### Parsing User Input

- `parse()` accepts only unambiguous year-first strings (`YYYY/MM/DD` or `YYYY-MM-DD`, with optional `HH:MM` or `HH:MM:SS` after a space or `T`).
- `fromFormat()` matches any explicit token pattern against a specific locale.
- Both reject trailing garbage and impossible dates (`1404/12/30`), normalize digits and Arabic keyboard variants, and lock microseconds to `000000`.

```php
use Dynamatic\Jalali\JalaliDate;

$a = JalaliDate::parse('1404/12/29');
$b = JalaliDate::parse('۱۴۰۴-۱۲-۲۹ ۱۴:۰۵:۳۰');
$c = JalaliDate::fromFormat('j F Y', '۲۹ اسفند ۱۴۰۴', locale: 'fa');
$d = JalaliDate::fromFormat('j F Y', '1 farvardin 1404', locale: 'en');
$e = JalaliDate::fromFormat('j F Y', '1 фарвардин 1404', locale: 'tg');
```

### Date Arithmetic & Boundaries

```php
use Dynamatic\Jalali\JalaliDate;

$date = JalaliDate::fromJalali(1404, 6, 31, 9, 15, 0);

$date->addDays(1)->format('Y/m/d H:i:s'); // "1404/07/01 09:15:00" (DST-safe calendar day)
$date->addMonths(1)->format('Y/m/d');     // "1404/07/30" (clamped)
$date->addMonths(6)->format('Y/m/d');     // "1404/12/29" (1404 is non-leap)

JalaliDate::fromJalali(1403, 12, 30)->addYears(1)->format('Y/m/d'); // "1404/12/29"

$date->startOfMonth()->format('Y/m/d H:i:s'); // "1404/06/01 00:00:00"
$date->endOfYear()->format('Y/m/d H:i:s');    // "1404/12/29 23:59:59"
```

### Calendar Math, Digits & Normalization

```php
use Dynamatic\Jalali\ArabicNormalizer;
use Dynamatic\Jalali\CalendarMath;
use Dynamatic\Jalali\Digits;

[$jy, $jm, $jd] = CalendarMath::toJalali(2025, 3, 21);    // [1404, 1, 1]
[$gy, $gm, $gd] = CalendarMath::toGregorian(1403, 12, 30); // [2025, 3, 20]

CalendarMath::isLeapYear(1403);              // true (30 Esfand)
CalendarMath::daysInMonth(1403, 12);         // 30
CalendarMath::daysInGregorianMonth(1900, 2); // 28

Digits::toPersian('1,234.56', true); // "۱٬۲۳۴٫۵۶"
Digits::toArabicIndic('1404/12/۲۹'); // "١٤٠٤/١٢/٢٩"
Digits::toAscii('۱٬۲۳۴٫۵۶', true);   // "1,234.56"

// Preserves آ, ئ, ZWNJ (U+200C), and Pashto/Kurdish letters (ۍ ې ێ ە ڵ ڕ)
ArabicNormalizer::normalize("مى\u{200C}رود كلاس مدرسة");         // "می‌رود کلاس مدرسه"
ArabicNormalizer::normalize('أحمد إيران', normalizeHamza: true); // "احمد ایران"
```

---

## Supported Locales

Month arrays (`LocaleNames::months()`, `shortMonths()`) are 0-indexed (`0..11`). Weekday arrays (`weekdays()`, `shortWeekdays()`) are Saturday-first (`0 = Saturday .. 6 = Friday`).

| Code | Language | First Month | Last Month | Saturday | AM / PM |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `fa` | Persian | فروردین | اسفند | شنبه | `ق.ظ` / `ب.ظ` |
| `fa-AF` | Dari | حمل | حوت | شنبه | `ق.ظ` / `ب.ظ` |
| `ps` | Pashto | وری | کب | شنبه | `غ.م` / `غ.و` |
| `ckb` | Kurdish Sorani | خاکەلێوە | ڕەشەمە | شەممە | `پ.ن` / `د.ن` |
| `tg` | Tajik (Cyrillic) | Фарвардин | Исфанд | Шанбе | `п.з` / `б.з` |
| `en` | English (Latin) | Farvardin | Esfand | Shanbeh | `AM` / `PM` |

---

## Format Tokens

| Category | Tokens | Notes |
| :--- | :--- | :--- |
| **Year** | `Y`, `y`, `o`, `L` | Localized when `persianDigits: true`; `kurdishOffset: true` shifts display year by `+1321` for `ckb` |
| **Month** | `m`, `n`, `t`, `F`, `M` | Numeric tokens localized when `persianDigits: true` |
| **Day & Week** | `d`, `j`, `z`, `W`, `w`, `N`, `l`, `D`, `S` | `W` is Saturday-first (`01`..`53`, never splits across years); `S` emits English ordinals when `locale: 'en'` |
| **Time & Zone** | `a`, `A`, `g`, `G`, `h`, `H`, `i`, `s`, `u`, `v`, `B`, `I`, `O`, `P`, `p`, `Z`, `e`, `T` | Delegated to `DateTimeImmutable::format()`; digits localized when `persianDigits: true` |
| **ISO / Unix** | `c`, `r`, `U`, `X`, `x` | Gregorian ASCII output; never converted or localized |
| **Escapes** | `\x`, `\\a`, `\\\a`, `\س\ا\ع\ت g:i` | Preserves literal ASCII and multibyte UTF-8 characters |

<details>
<summary><strong>Full Public API Reference</strong></summary>

- **`JalaliDate`** (`final readonly`) — `now()`, `fromGregorian()`, `fromJalali()`, `fromTimestamp()`, `fromDateTime()`, `parse()`, `fromFormat()`, `toDateTimeImmutable()`, `timezone()`, `withTimezone()`, `format()`, `year()`, `month()`, `day()`, `hour()`, `minute()`, `second()`, `weekday()`, `dayOfYear()`, `timestamp()`, `isLeapYear()`, `daysInMonth()`, `diff()`, `addDays()`, `addMonths()`, `addYears()`, `startOfDay()`, `endOfDay()`, `startOfMonth()`, `endOfMonth()`, `startOfYear()`, `endOfYear()`
- **`CalendarMath`** (`final`) — `MIN_JALALI_YEAR = 1178`, `MAX_JALALI_YEAR = 1633`, `MIN_GREGORIAN_DATE = '1799-03-21'`, `MAX_GREGORIAN_DATE = '2255-03-20'`, `MIN_JDN = 2378211`, `MAX_JDN = 2544760`, `toJalali()`, `toGregorian()`, `isLeapYear()`, `isGregorianLeapYear()`, `daysInMonth()`, `daysInGregorianMonth()`, `assertValidJalaliDate()`, `assertValidGregorianDate()`
- **`FormatOptions`** (`final readonly`) — `__construct(string $locale = 'fa', bool $persianDigits = false, bool $normalizeOrder = false, bool $kurdishOffset = false)`
- **`LocaleNames`** (`final`) — `KURDISH_YEAR_OFFSET = 1321`, `months()`, `shortMonths()`, `weekdays()`, `shortWeekdays()`, `amPm()`
- **`Digits`** (`final`) — `toPersian()`, `toArabicIndic()`, `toAscii()`
- **`ArabicNormalizer`** (`final`) — `normalize()`
- **`PersianFormatNormalizer`** (`final`) — `normalize()`

</details>

---

## Supported Range & Exceptions

Verified with zero round-trip mismatches over **`166,550` consecutive days** (`1178-01-01..1633-12-29` SH ↔ `1799-03-21..2255-03-20` CE, `JDN 2378211..2544760`), including every day in `1900–2100` CE (`73,414` days).

| Exception | Trigger |
| :--- | :--- |
| `\OutOfRangeException` | Date falls outside `1178-01-01..1633-12-29` SH / `1799-03-21..2255-03-20` CE (including `withTimezone()` shifts and large offsets) |
| `\InvalidArgumentException` | Impossible date/time (`1404/12/30`, `1900-02-29`, hour `24`), unsupported locale, invalid UTF-8, or malformed parser input |

---

## Performance & Cross-Language Parity

Measured with `php scripts/benchmark.php` (`100,000` conversions per direction):

| Operation | PHP 8.2.37 CLI | PHP 8.6.1 CLI |
| :--- | :--- | :--- |
| `CalendarMath::toJalali()` | `1,207,545 ops/sec` (`0.0828s`) | `1,270,062 ops/sec` (`0.0787s`) |
| `CalendarMath::toGregorian()` | `1,327,414 ops/sec` (`0.0753s`) | `1,392,586 ops/sec` (`0.0718s`) |

Shared parity fixture [`tests/fixtures/jalali-vectors.json`](tests/fixtures/jalali-vectors.json) covers `118` boundary, leap, equinox, century, and sampled dates (SHA-256: `2b8687f96f1d5866fb90e22bde7736a3ad6b18be1d1c41a38c0b8221ae126a12`), mirrored by `@dynamatic/jalali-datepicker` to assert identical JS/PHP results.

---

## Architecture Overview (`src/`)

```text
src/
├── CalendarMath.php            # Break-table conversion, leap-year math, and bounds validation
├── JalaliDate.php              # Immutable DateTimeImmutable wrapper, arithmetic, and strict parsers
├── FormatOptions.php           # Readonly formatting options with fail-fast locale validation
├── FormatTokenizer.php         # @internal UTF-8-safe byte-level token formatter
├── PersianFormatNormalizer.php # Escape-aware Persian word-order normalizer
├── LocaleNames.php             # Six regional month, weekday, and AM/PM name tables
├── Digits.php                  # Persian, Arabic-Indic, and ASCII numeral/separator conversion
└── ArabicNormalizer.php        # ZWNJ-safe O(n) strtr() Arabic-to-Persian letter normalizer
```

---

## Development

```bash
composer validate --strict   # Validate composer.json schema
composer lint:syntax         # Parallel PHP syntax check
composer phpcs               # PSR-12 and PHPCompatibility (8.2-)
composer phpstan             # Static analysis (level: max)
composer test                # PHPUnit suite (excludes @group benchmark)
composer bench               # Run conversion throughput benchmark
```

---

## License

[MIT](LICENSE) © 2026 Mahyar Dayani

---

## Changelog

Full release history is maintained in [CHANGELOG.md](CHANGELOG.md).

### v1.0.1

- **Standalone Release ZIP:** Added `jalali-php.zip` (`jalali/autoload.php`, `jalali/LICENSE`, and the 8 PHP class files) as a GitHub Release asset for Composer-free projects, verified with an automated smoke test in `release.yml`.
- **Documentation & Badges:** Added standalone ZIP and Composer/Packagist quick-start instructions and switched the version badge to the live Packagist badge.

### v1.0.0

- **Calendar Engine:** Released zero-dependency `CalendarMath` covering `1178-01-01..1633-12-29` SH (`166,550` verified days) with strict bounds and century leap-year validation.
- **Value Object & Formatting:** Added immutable `JalaliDate` (`UTC` default), `FormatOptions`, escape-aware `PersianFormatNormalizer`, byte-level `FormatTokenizer`, and strict `parse()` / `fromFormat()` parsers.
- **Localization & Text:** Shipped `LocaleNames` (`fa`, `fa-AF`, `ps`, `ckb`, `tg`, `en`), `Digits`, and ZWNJ-safe `ArabicNormalizer`, plus shared parity fixture `tests/fixtures/jalali-vectors.json`.
