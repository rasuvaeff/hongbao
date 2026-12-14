<?php

declare(strict_types=1);

namespace Rasuvaeff\Hongbao;

/**
 * Splits an envelope evenly (普通红包, the "ordinary" fixed-amount red
 * envelope): everyone gets the same amount, and the indivisible remainder
 * of one fen each is spread over the first parts.
 *
 * Deterministic — no randomness is involved, the same envelope always
 * splits the same way.
 *
 * @api
 */
final readonly class EvenSplitter implements EnvelopeSplitter
{
    #[\Override]
    public function split(RedEnvelope $envelope): array
    {
        $totalFen = $envelope->getTotalFen();
        $count = $envelope->getCount();

        $base = intdiv($totalFen, $count);
        $withExtra = $totalFen % $count;

        $parts = [];

        for ($part = 0; $part < $count; $part++) {
            $parts[] = $base + ($part < $withExtra ? 1 : 0);
        }

        return $parts;
    }
}
