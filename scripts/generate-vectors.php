<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/CalendarMath.php';

use Dynamatic\Jalali\CalendarMath;

/**
 * Builds a single fixture vector entry.
 *
 * @return array{
 *     gregorian: array{0: int, 1: int, 2: int},
 *     jalali: array{0: int, 1: int, 2: int},
 *     isLeap: bool,
 *     daysInMonth: int,
 *     weekday: int,
 *     tag: string
 * }
 */
$makeVector = static function (int $gy, int $gm, int $gd, string $tag): array {
    [$jy, $jm, $jd] = CalendarMath::toJalali($gy, $gm, $gd);
    $dt = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $gy, $gm, $gd), new DateTimeZone('UTC'));
    $weekday = (((int) $dt->format('w')) + 1) % 7;

    return [
        'gregorian' => [$gy, $gm, $gd],
        'jalali' => [$jy, $jm, $jd],
        'isLeap' => CalendarMath::isLeapYear($jy),
        'daysInMonth' => CalendarMath::daysInMonth($jy, $jm),
        'weekday' => $weekday,
        'tag' => $tag,
    ];
};

/** @var array<string, array{gregorian: array{0: int, 1: int, 2: int}, jalali: array{0: int, 1: int, 2: int}, isLeap: bool, daysInMonth: int, weekday: int, tag: string}> $entries */
$entries = [];

$add = static function (int $gy, int $gm, int $gd, string $tag) use (&$entries, $makeVector): void {
    $key = sprintf('%04d-%02d-%02d', $gy, $gm, $gd);
    if (!isset($entries[$key])) {
        $entries[$key] = $makeVector($gy, $gm, $gd, $tag);
    }
};

// Exact bounds
$add(1799, 3, 21, 'bound-min');
$add(2255, 3, 20, 'bound-max');

// Gregorian century edge years (non-leap 1900, 2100; leap 2000)
$add(1900, 1, 1, 'century-1900-start');
$add(1900, 2, 28, 'century-1900-feb-28');
$add(1900, 3, 1, 'century-1900-mar-01');
$add(2000, 2, 29, 'century-2000-leap-day');
$add(2100, 1, 1, 'century-2100-start');
$add(2100, 2, 28, 'century-2100-feb-28');
$add(2100, 3, 1, 'century-2100-mar-01');
$add(2100, 12, 31, 'century-2100-end');

// Required edge Jalali years: equinox (1/1) and end-of-year (12/29 or 12/30)
$edgeYears = [1178, 1395, 1399, 1403, 1404, 1407, 1408, 1411, 1412, 1633];
foreach ($edgeYears as $jy) {
    $isLeap = CalendarMath::isLeapYear($jy);
    $label = $isLeap ? 'leap' : 'common';

    [$gy1, $gm1, $gd1] = CalendarMath::toGregorian($jy, 1, 1);
    $add($gy1, $gm1, $gd1, sprintf('equinox-%d', $jy));

    $lastDay = CalendarMath::daysInMonth($jy, 12);
    [$gyEnd, $gmEnd, $gdEnd] = CalendarMath::toGregorian($jy, 12, $lastDay);
    $add($gyEnd, $gmEnd, $gdEnd, sprintf('%s-%d-end', $label, $jy));
}

// Equinox samples across 1900..2100 CE (Jalali 1279..1479 SH)
for ($jy = 1280; $jy <= 1479; $jy += 5) {
    [$gy, $gm, $gd] = CalendarMath::toGregorian($jy, 1, 1);
    $add($gy, $gm, $gd, sprintf('equinox-%d', $jy));
}

// Deterministic mid-year samples across 1900..2100 CE
$sampleMonths = [1, 4, 7, 10, 12];
for ($gy = 1900; $gy <= 2100; $gy += 4) {
    $gm = $sampleMonths[($gy - 1900) % count($sampleMonths)];
    $gd = min(15 + (($gy * 3) % 14), CalendarMath::daysInGregorianMonth($gy, $gm));
    $add($gy, $gm, $gd, sprintf('sample-%04d-%02d-%02d', $gy, $gm, $gd));
}

ksort($entries);

$payload = [
    'schemaVersion' => 1,
    'bounds' => [
        'minJalali' => [CalendarMath::MIN_JALALI_YEAR, 1, 1],
        'maxJalali' => [CalendarMath::MAX_JALALI_YEAR, 12, 29],
        'minGregorian' => [1799, 3, 21],
        'maxGregorian' => [2255, 3, 20],
        'minJdn' => CalendarMath::MIN_JDN,
        'maxJdn' => CalendarMath::MAX_JDN,
        'totalDays' => (CalendarMath::MAX_JDN - CalendarMath::MIN_JDN) + 1,
    ],
    'vectors' => array_values($entries),
    'invalidJalali' => [
        [1404, 12, 30],
        [1633, 12, 30],
        [1404, 13, 1],
        [1405, 0, 1],
        [1405, 7, 31],
    ],
    'outOfRange' => [
        'jalali' => [
            [1177, 12, 29],
            [1634, 1, 1],
        ],
        'gregorian' => [
            [1799, 3, 20],
            [2255, 3, 21],
        ],
    ],
];

$json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
$targetPath = dirname(__DIR__) . '/tests/fixtures/jalali-vectors.json';
$targetDir = dirname($targetPath);

if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
    fwrite(STDERR, sprintf("Failed to create directory: %s\n", $targetDir));
    exit(1);
}

if (file_put_contents($targetPath, $json) === false) {
    fwrite(STDERR, sprintf("Failed to write fixture: %s\n", $targetPath));
    exit(1);
}

$hash = hash_file('sha256', $targetPath);
if ($hash === false) {
    fwrite(STDERR, "Failed to compute SHA-256 checksum.\n");
    exit(1);
}

fwrite(STDOUT, sprintf("Generated %d vectors -> %s\n", count($payload['vectors']), $targetPath));
fwrite(STDOUT, sprintf("SHA-256: %s\n", $hash));
