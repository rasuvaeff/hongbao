<?php

declare(strict_types=1);

namespace Rasuvaeff\Hongbao;

/**
 * An immutable red envelope (红包): a total amount in fen (分, 1/100 of a
 * yuan) and the number of parts it must be split into.
 *
 * The constructor enforces the two hard constraints every split relies on:
 * the total is at least 1 fen, and the count never exceeds the total — every
 * part of a red envelope must be worth at least 1 fen, so 5 fen cannot be
 * split between 6 people.
 *
 * @api
 */
final readonly class RedEnvelope
{
    public function __construct(
        private int $totalFen,
        private int $count,
    ) {
        if ($totalFen < 1) {
            throw new \InvalidArgumentException(
                sprintf('Total must be at least 1 fen, got %d', $totalFen),
            );
        }

        if ($count < 1) {
            throw new \InvalidArgumentException(
                sprintf('Count must be at least 1, got %d', $count),
            );
        }

        if ($count > $totalFen) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Count must not exceed the total: %d parts cannot each get at least 1 fen out of %d',
                    $count,
                    $totalFen,
                ),
            );
        }
    }

    public function getTotalFen(): int
    {
        return $this->totalFen;
    }

    public function getCount(): int
    {
        return $this->count;
    }

    public function withTotalFen(int $totalFen): self
    {
        return new self(totalFen: $totalFen, count: $this->count);
    }

    public function withCount(int $count): self
    {
        return new self(totalFen: $this->totalFen, count: $count);
    }
}
