<?php

declare(strict_types=1);

namespace Rasuvaeff\Hongbao\Tests;

use Random\Engine\Mt19937;
use Random\Randomizer;
use Rasuvaeff\Hongbao\LuckyMoneySplitter;
use Rasuvaeff\Hongbao\RedEnvelope;
use Rasuvaeff\PropertyTesting\Classify;
use Rasuvaeff\PropertyTesting\Gen;
use Rasuvaeff\PropertyTesting\Property;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
#[Covers(LuckyMoneySplitter::class)]
final class LuckyMoneySplitterTest
{
    private LuckyMoneySplitter $splitter;

    #[BeforeTest]
    public function setUp(): void
    {
        $this->splitter = new LuckyMoneySplitter();
    }

    public function singlePartEnvelopeSplitsIntoTheWholeTotal(): void
    {
        $parts = $this->splitter->split(new RedEnvelope(totalFen: 12_345, count: 1));

        Assert::same($parts, [12_345]);
    }

    /**
     * total == count collapses every draw bound to exactly 1 fen, so any
     * engine — secure, seeded or broken-in-the-widest-way — must produce
     * all ones. This is also what kills bound mutants deterministically:
     * a bound one fen wider lets a draw of 2 through and breaks the sum.
     */
    public function tightEnvelopeAlwaysSplitsIntoAllOnes(): void
    {
        $envelope = new RedEnvelope(totalFen: 5, count: 5);

        for ($run = 0; $run < 20; $run++) {
            Assert::same($this->splitter->split($envelope), [1, 1, 1, 1, 1]);
        }
    }

    public function partsStayWithinTheDerivedBounds(): void
    {
        // Every part is at most total - count + 1: the other parts need
        // 1 fen each, whatever the draws are.
        $parts = $this->splitter->split(new RedEnvelope(totalFen: 1_000, count: 10));

        Assert::true(min($parts) >= 1);
        Assert::true(max($parts) <= 991);
    }

    public function sameSeedProducesTheSameSplit(): void
    {
        $envelope = new RedEnvelope(totalFen: 8_888, count: 8);
        $a = new LuckyMoneySplitter(new Randomizer(new Mt19937(42)));
        $b = new LuckyMoneySplitter(new Randomizer(new Mt19937(42)));

        Assert::same($a->split($envelope), $b->split($envelope));
    }

    public function withRandomizerReplacesTheEngine(): void
    {
        $envelope = new RedEnvelope(totalFen: 1_000, count: 10);
        $original = new LuckyMoneySplitter(new Randomizer(new Mt19937(7)));
        $replaced = $original->withRandomizer(new Randomizer(new Mt19937(8)));

        Assert::same(
            $replaced->split($envelope),
            (new LuckyMoneySplitter(new Randomizer(new Mt19937(8))))->split($envelope),
        );
        Assert::same(
            $original->split($envelope),
            (new LuckyMoneySplitter(new Randomizer(new Mt19937(7))))->split($envelope),
        );
    }

    /**
     * The envelope contract over random envelopes: the parts sum to the
     * total exactly, there is one part per person, and every part fits
     * into [1 fen, total - count + 1].
     *
     * @param int<1, 100000> $totalFen
     */
    #[Property(runs: 300, auto: true)]
    public function splitPreservesTheEnvelopeContract(int $totalFen): void
    {
        $count = Gen::draw(Gen::intBetween(1, $totalFen));

        $parts = $this->splitter->split(new RedEnvelope(totalFen: $totalFen, count: $count));

        Assert::same(array_sum($parts), $totalFen);
        Assert::same(count($parts), $count);
        Assert::true(min($parts) >= 1);
        Assert::true(max($parts) <= $totalFen - $count + 1);

        Classify::when($count === 1, 'single-part envelope');
        Classify::when($count === $totalFen, 'tight envelope');
    }

    /** @return iterable<string, array{int}> */
    public static function splitPreservesTheEnvelopeContractExamples(): iterable
    {
        yield 'minimal envelope' => [1];
        yield 'two fen' => [2];
        yield 'upper edge of the range' => [100_000];
    }

    /**
     * Reproducibility: the same seed splits the same envelope identically.
     *
     * @param int<1, 2147483647> $seed
     * @param int<500, 100000> $totalFen
     * @param int<1, 500> $count
     */
    #[Property(runs: 200, auto: true)]
    public function sameSeedAlwaysSplitsIdentically(int $seed, int $totalFen, int $count): void
    {
        $envelope = new RedEnvelope(totalFen: $totalFen, count: $count);

        $first = new LuckyMoneySplitter(new Randomizer(new Mt19937($seed)));
        $second = new LuckyMoneySplitter(new Randomizer(new Mt19937($seed)));

        Assert::same($first->split($envelope), $second->split($envelope));
    }

    /** @return iterable<string, array{int, int, int}> */
    public static function sameSeedAlwaysSplitsIdenticallyExamples(): iterable
    {
        yield 'single part' => [42, 500, 1];
        yield 'tight envelope' => [7, 500, 500];
        yield 'a remainder-heavy split' => [1024, 999, 3];
    }
}
