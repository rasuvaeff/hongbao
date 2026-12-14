<?php

declare(strict_types=1);

use Rasuvaeff\Hongbao\EvenSplitter;
use Rasuvaeff\Hongbao\RedEnvelope;

require dirname(__DIR__) . '/vendor/autoload.php';

// 普通红包, the "ordinary" fixed-amount envelope: everyone gets the same,
// and the indivisible remainder of one fen goes to the first parts.
$envelope = new RedEnvelope(totalFen: 1_000, count: 3);

$parts = (new EvenSplitter())->split($envelope);

foreach ($parts as $i => $part) {
    printf("#%d: %s CNY\n", $i + 1, number_format($part / 100, 2));
}

printf("sum preserved exactly: %s CNY\n", number_format(array_sum($parts) / 100, 2));
printf("largest - smallest: %d fen\n", max($parts) - min($parts));
