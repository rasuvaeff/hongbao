<?php

declare(strict_types=1);

namespace Rasuvaeff\Hongbao\Benchmarks;

use Rasuvaeff\Hongbao\EvenSplitter;
use Rasuvaeff\Hongbao\RedEnvelope;
use Testo\Bench;

final class EvenSplitterBench
{
    #[Bench(
        callables: [
            '100 parts' => [self::class, 'splitHundred'],
        ],
        calls: 10_000,
        iterations: 10,
    )]
    public static function splitTen(): array
    {
        return (new EvenSplitter())->split(new RedEnvelope(totalFen: 100_000, count: 10));
    }

    public static function splitHundred(): array
    {
        return (new EvenSplitter())->split(new RedEnvelope(totalFen: 100_000, count: 100));
    }
}
