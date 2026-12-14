<?php

declare(strict_types=1);

namespace Rasuvaeff\Hongbao\Tests;

use Rasuvaeff\Hongbao\RedEnvelope;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Expect;
use Testo\Test;

#[Test]
#[Covers(RedEnvelope::class)]
final class RedEnvelopeTest
{
    public function storesTotalAndCount(): void
    {
        $envelope = new RedEnvelope(totalFen: 8888, count: 8);

        Assert::same($envelope->getTotalFen(), 8888);
        Assert::same($envelope->getCount(), 8);
    }

    public function acceptsTheMinimalEnvelope(): void
    {
        $envelope = new RedEnvelope(totalFen: 1, count: 1);

        Assert::same($envelope->getTotalFen(), 1);
        Assert::same($envelope->getCount(), 1);
    }

    #[DataProvider('invalidTotalProvider')]
    public function rejectsInvalidTotal(int $totalFen, string $message): void
    {
        Expect::exception(\InvalidArgumentException::class)->withMessage($message);

        new RedEnvelope(totalFen: $totalFen, count: 1);
    }

    public static function invalidTotalProvider(): iterable
    {
        yield 'zero total' => [0, 'Total must be at least 1 fen, got 0'];
        yield 'negative total' => [-100, 'Total must be at least 1 fen, got -100'];
    }

    public function rejectsZeroCount(): void
    {
        Expect::exception(\InvalidArgumentException::class)->withMessage('Count must be at least 1, got 0');

        new RedEnvelope(totalFen: 100, count: 0);
    }

    public function rejectsNegativeCount(): void
    {
        Expect::exception(\InvalidArgumentException::class)->withMessage('Count must be at least 1, got -3');

        new RedEnvelope(totalFen: 100, count: -3);
    }

    public function rejectsCountAboveTotal(): void
    {
        Expect::exception(\InvalidArgumentException::class)
            ->withMessage('Count must not exceed the total: 6 parts cannot each get at least 1 fen out of 5');

        new RedEnvelope(totalFen: 5, count: 6);
    }

    public function withTotalFenReturnsANewInstance(): void
    {
        $envelope = new RedEnvelope(totalFen: 100, count: 4);
        $changed = $envelope->withTotalFen(totalFen: 200);

        Assert::same($changed->getTotalFen(), 200);
        Assert::same($changed->getCount(), 4);
        Assert::same($envelope->getTotalFen(), 100);
    }

    public function withCountReturnsANewInstance(): void
    {
        $envelope = new RedEnvelope(totalFen: 100, count: 4);
        $changed = $envelope->withCount(count: 10);

        Assert::same($changed->getTotalFen(), 100);
        Assert::same($changed->getCount(), 10);
        Assert::same($envelope->getCount(), 4);
    }

    public function withersRevalidateTheEnvelope(): void
    {
        Expect::exception(\InvalidArgumentException::class)
            ->withMessage('Count must not exceed the total: 11 parts cannot each get at least 1 fen out of 10');

        (new RedEnvelope(totalFen: 10, count: 2))->withCount(count: 11);
    }
}
