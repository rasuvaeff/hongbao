<?php

declare(strict_types=1);

use Rasuvaeff\Hongbao\LuckyMoneySplitter;
use Rasuvaeff\Hongbao\RedEnvelope;

require dirname(__DIR__) . '/vendor/autoload.php';

// 88.88 CNY (8 888 fen) shared between 8 people, WeChat-style 拼手气红包.
$envelope = new RedEnvelope(totalFen: 8_888, count: 8);

$splitter = new LuckyMoneySplitter();
$parts = $splitter->split($envelope);

printf("红包 red envelope: %s CNY for %d people\n", number_format($envelope->getTotalFen() / 100, 2), $envelope->getCount());

foreach ($parts as $i => $part) {
    printf("  #%d: %s CNY\n", $i + 1, number_format($part / 100, 2));
}

printf("sum preserved exactly: %s CNY\n", number_format(array_sum($parts) / 100, 2));

$best = array_keys($parts, max($parts))[0];
printf("手气王 (best luck): #%d with %s CNY\n", $best + 1, number_format(max($parts) / 100, 2));
