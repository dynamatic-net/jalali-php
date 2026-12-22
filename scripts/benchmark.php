<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/CalendarMath.php';

use Dynamatic\Jalali\CalendarMath;

const ITERATIONS = 100000;
const MIN_OPS_PER_SEC = 250000.0;

/** @var list<array{0: int, 1: int, 2: int}> $gregorianDates */
$gregorianDates = [];
/** @var list<array{0: int, 1: int, 2: int}> $jalaliDates */
$jalaliDates = [];

$cursor = new DateTimeImmutable('1900-01-01', new DateTimeZone('UTC'));
$oneDay = new DateInterval('P1D');
$sampleCount = 50000;

for ($i = 0; $i < $sampleCount; $i++) {
    $gy = (int) $cursor->format('Y');
    $gm = (int) $cursor->format('n');
    $gd = (int) $cursor->format('j');
    $gregorianDates[] = [$gy, $gm, $gd];
    $jalaliDates[] = CalendarMath::toJalali($gy, $gm, $gd);
    $cursor = $cursor->add($oneDay);
}

// Warm-up pass
for ($i = 0; $i < 1000; $i++) {
    CalendarMath::toJalali($gregorianDates[$i][0], $gregorianDates[$i][1], $gregorianDates[$i][2]);
    CalendarMath::toGregorian($jalaliDates[$i][0], $jalaliDates[$i][1], $jalaliDates[$i][2]);
}

$checksum = 0;
$start = hrtime(true);
for ($i = 0; $i < ITERATIONS; $i++) {
    $d = $gregorianDates[$i % $sampleCount];
    $j = CalendarMath::toJalali($d[0], $d[1], $d[2]);
    $checksum += $j[2];
}
$toJalaliElapsed = (hrtime(true) - $start) / 1e9;
$toJalaliOps = ITERATIONS / $toJalaliElapsed;

$start = hrtime(true);
for ($i = 0; $i < ITERATIONS; $i++) {
    $j = $jalaliDates[$i % $sampleCount];
    $g = CalendarMath::toGregorian($j[0], $j[1], $j[2]);
    $checksum += $g[2];
}
$toGregorianElapsed = (hrtime(true) - $start) / 1e9;
$toGregorianOps = ITERATIONS / $toGregorianElapsed;

fwrite(STDOUT, sprintf(
    "toJalali:    %d ops in %.4fs = %s ops/sec\n",
    ITERATIONS,
    $toJalaliElapsed,
    number_format($toJalaliOps, 0)
));
fwrite(STDOUT, sprintf(
    "toGregorian: %d ops in %.4fs = %s ops/sec\n",
    ITERATIONS,
    $toGregorianElapsed,
    number_format($toGregorianOps, 0)
));
fwrite(STDOUT, sprintf("Target:      >= %s ops/sec (checksum=%d)\n", number_format(MIN_OPS_PER_SEC, 0), $checksum));

if ($toJalaliOps < MIN_OPS_PER_SEC || $toGregorianOps < MIN_OPS_PER_SEC) {
    fwrite(STDERR, "Benchmark FAILED: throughput below minimum target.\n");
    exit(1);
}

fwrite(STDOUT, "Benchmark PASSED.\n");
