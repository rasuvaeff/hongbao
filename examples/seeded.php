<?php

declare(strict_types=1);

use Random\Engine\Mt19937;
use Random\Randomizer;
use Rasuvaeff\Hongbao\LuckyMoneySplitter;
use Rasuvaeff\Hongbao\RedEnvelope;

require dirname(__DIR__) . '/vendor/autoload.php';

// A seeded engine makes a lucky split reproducible: same seed, same parts.
// Useful for fixtures and golden tests. The default splitter (no argument)
// uses the cryptographically secure engine instead.
$envelope = new RedEnvelope(totalFen: 6_666, count: 6);

$seed = 2026;
$a = new LuckyMoneySplitter(new Randomizer(new Mt19937($seed)));
$b = new LuckyMoneySplitter(new Randomizer(new Mt19937($seed)));

printf("seed %d, two splitters:\n", $seed);

$first = $a->split($envelope);
$second = $b->split($envelope);

foreach ($first as $i => $part) {
    printf("  #%d: %s CNY\n", $i + 1, number_format($part / 100, 2));
}

printf("identical output: %s\n", $first === $second ? 'yes' : 'no');
