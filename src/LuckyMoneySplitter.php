<?php

declare(strict_types=1);

namespace Rasuvaeff\Hongbao;

use Random\Randomizer;

/**
 * Splits an envelope the WeChat "lucky money" way (拼手气红包): every part is
 * random, and grabbing early is an advantage.
 *
 * Uses the double-the-average method (二倍均值法): each draw is uniform over
 * `[1, 2 × ⌊remaining / parts left⌋ − 1]`, and the last part takes whatever
 * remains. The expected value of every draw equals the current average, so
 * the split is fair in expectation while the exact-sum contract holds: the
 * draw bound keeps enough fen for every part still unassigned, so no draw
 * can force a part below 1 fen.
 *
 * The default {@see Randomizer} uses the engine PHP considers
 * cryptographically secure. Inject a seeded engine (for example
 * `new Randomizer(new Random\Engine\Mt19937($seed))`) for reproducible
 * splits in tests and fixtures.
 *
 * @api
 */
final readonly class LuckyMoneySplitter implements EnvelopeSplitter
{
    public function __construct(
        private Randomizer $randomizer = new Randomizer(),
    ) {}

    #[\Override]
    public function split(RedEnvelope $envelope): array
    {
        $remaining = $envelope->getTotalFen();
        $partsLeft = $envelope->getCount();
        $parts = [];

        while ($partsLeft > 1) {
            // The doubled floored average cannot overflow: partsLeft >= 2
            // keeps the average at half the remaining total at most, so
            // 2 * $average - 1 always stays within the remaining total.
            $average = intdiv($remaining, $partsLeft);

            $part = $this->randomizer->getInt(1, 2 * $average - 1);

            $parts[] = $part;
            $remaining -= $part;
            $partsLeft--;
        }

        // The last part takes the rest: the draw bound above guarantees it
        // is at least 1 fen.
        $parts[] = $remaining;

        return $parts;
    }

    public function withRandomizer(Randomizer $randomizer): self
    {
        return new self(randomizer: $randomizer);
    }
}
