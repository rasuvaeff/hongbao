<?php

declare(strict_types=1);

namespace Rasuvaeff\Hongbao\Benchmarks;

use Rasuvaeff\Hongbao\LuckyMoneySplitter;
use Rasuvaeff\Hongbao\RedEnvelope;
use Random\Engine\PcgOneseq128XslRr64;
use Random\Randomizer;
use Testo\Bench;

/**
 * A fast userspace engine, not the default secure one: the benchmark
 * measures the split algorithm, not the entropy source.
 */
final class LuckyMoneySplitterBench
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
        return (new LuckyMoneySplitter(new Randomizer(new PcgOneseq128XslRr64(1))))
            ->split(new RedEnvelope(totalFen: 100_000, count: 10));
    }

    public static function splitHundred(): array
    {
        return (new LuckyMoneySplitter(new Randomizer(new PcgOneseq128XslRr64(1))))
            ->split(new RedEnvelope(totalFen: 100_000, count: 100));
    }
}
