# Changelog

All notable changes to `dynamatic/jalali` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.1] - 2026-12-26

### Added

- **Standalone release ZIP (`jalali-php.zip`):** Attach a Composer-free archive containing `jalali/autoload.php`, `jalali/LICENSE`, and the 8 PHP class files to every GitHub Release, verified with an automated autoload and traversal-guard smoke test in `release.yml`.

### Changed

- **Documentation & badges:** Document both standalone ZIP and Composer/Packagist installation in `README.md`, and switch the version badge to the live Packagist badge.

## [1.0.0] - 2026-12-26

### Added

- **Project scaffold & QA pipeline:**
  - Zero-dependency `composer.json` (`"require": { "php": ">=8.2" }`, no `ext-mbstring`, MIT license).
  - Strict QA configuration: `phpcs.xml.dist` (`PSR-12` + `PHPCompatibility` `8.2-`), `phpstan.neon` (`level: max`), `phpunit.xml.dist` (strict flags, excludes `@group benchmark`), and GitHub Actions CI matrix across PHP `8.2`–`8.6`.
- **Exact break-table calendar math:**
  - `CalendarMath` covering the bijective range `1178-01-01..1633-12-29` SH ↔ `1799-03-21..2255-03-20` CE (JDN `2378211..2544760`, `166,550` consecutive days with `0` round-trip mismatches; plus `73,414`-day `1900–2100` CE round-trip verification).
  - Explicit `\OutOfRangeException` outside verified bounds and `\InvalidArgumentException` on impossible Jalali or Gregorian dates (including century non-leap years `1900` and `2100`).
  - Shared parity fixture `tests/fixtures/jalali-vectors.json` (`schemaVersion: 1`, SHA-256 `2b8687f96f1d5866fb90e22bde7736a3ad6b18be1d1c41a38c0b8221ae126a12`) via `scripts/generate-vectors.php` and throughput benchmark `scripts/benchmark.php` (`>= 250,000 ops/sec`).
- **Regional locale packs, digits & ZWNJ-safe normalizer:**
  - `LocaleNames` with 6 canonical locales (`fa`, `fa-AF`, `ps` using Persian/Pashto kaf `ک` `U+06A9`, `ckb` with authentic Sorani letters and `KURDISH_YEAR_OFFSET = 1321`, official Cyrillic `tg`, and Latin `en`), 0-indexed months, and Saturday-first weekdays.
  - `Digits` (`toPersian()`, `toArabicIndic()`, `toAscii()`) with opt-in digit-flanked decimal/thousands separator conversion (`٫`/`٬` ↔ `.`/`,`).
  - `ArabicNormalizer` (`normalize()`) backed by O(n) `strtr()` preserving `آ`, `ئ`, ZWNJ (`U+200C`), and regional letters (`ۍ`, `ې`, `ێ`, `ە`, `ڵ`, `ڕ`), with opt-in hamza-carrier normalization.
- **Immutable value object, escape-aware formatting & strict parsers:**
  - `JalaliDate` (`final readonly class`) backed by `\DateTimeImmutable` with `UTC` default, microsecond locking on constructors/parsers, `withTimezone()` bounds checks, Saturday-first `weekday()`, 1-based `dayOfYear()`, `diff()`, DST-safe calendar-day `addDays()`, deterministically clamped `addMonths()`/`addYears()`, and `startOf*()`/`endOf*()` boundary helpers.
  - `FormatOptions` (`final readonly class`) with fail-fast locale validation (`locale`, `persianDigits`, `normalizeOrder`, `kurdishOffset`).
  - `PersianFormatNormalizer` with escape-aware O(n) reordering, yearless format preservation, unescaped-only ordinal `S` stripping, multibyte UTF-8 escape parity, and ISO/RFC pass-through.
  - `@internal` `FormatTokenizer` supporting ASCII byte-level UTF-8-safe scanning, full PHP-compatible token coverage (including non-splitting Saturday-first `W`/`o` and unlocalized Gregorian `c`/`r`/`U`/`X`/`x`), and display-only Kurdish `+1321` offset when `locale === 'ckb'`.
  - Strict ReDoS-free `parse()` and linear token-based `fromFormat()` with case-insensitive `/iu` month matching for `en`/`tg` and normalized exact matching for Arabic-script locales.
  - `tests/StaticHygieneTest.php` enforcing `declare(strict_types=1);`, zero WordPress symbols, and zero `mb_*` calls across `src/`.
- **Documentation**:
  - Added `README.md` and `CHANGELOG.md`.
