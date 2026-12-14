<?php

declare(strict_types=1);

namespace Rasuvaeff\Hongbao\Tests;

use Rasuvaeff\Hongbao\EvenSplitter;
use Rasuvaeff\Hongbao\RedEnvelope;
use Rasuvaeff\PropertyTesting\Classify;
use Rasuvaeff\PropertyTesting\Gen;
use Rasuvaeff\PropertyTesting\Property;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Lifecycle\BeforeTest;
use Testo\Test;

#[Test]
#[Covers(EvenSplitter::class)]
final class EvenSplitterTest
{
    private EvenSplitter $splitter;

    #[BeforeTest]
    public function setUp(): void
    {
        $this->splitter = new EvenSplitter();
    }

    #[DataProvider('exactSplitProvider')]
    public function splitsEvenlyWithTheRemainderOnTheFirstParts(int $totalFen, int $count, array $expected): void
    {
        $parts = $this->splitter->split(new RedEnvelope(totalFen: $totalFen, count: $count));

        Assert::same($parts, $expected);
    }

    public static function exactSplitProvider(): iterable
    {
        yield 'exact division' => [8_888, 8, [1_111, 1_111, 1_111, 1_111, 1_111, 1_111, 1_111, 1_111]];
        yield 'remainder over the first parts' => [100, 8, [13, 13, 13, 13, 12, 12, 12, 12]];
        yield 'remainder of one fen' => [3, 2, [2, 1]];
        yield 'one extra fen per first part' => [5, 3, [2, 2, 1]];
        yield 'tight envelope' => [5, 5, [1, 1, 1, 1, 1]];
        yield 'single part' => [12_345, 1, [12_345]];
        yield 'minimal envelope' => [1, 1, [1]];
    }

    /**
     * The envelope contract plus evenness over random envelopes: the parts
     * sum to the total exactly, there is one part per person, and the
     * amounts differ by at most one fen.
     *
     * @param int<1, 100000> $totalFen
     */
    #[Property(runs: 300, auto: true)]
    public function evenSplitDistributesTheRemainder(int $totalFen): void
    {
        $count = Gen::draw(Gen::intBetween(1, $totalFen));

        $parts = $this->splitter->split(new RedEnvelope(totalFen: $totalFen, count: $count));

        Assert::same(array_sum($parts), $totalFen);
        Assert::same(count($parts), $count);
        Assert::true(min($parts) >= 1);
        Assert::true(max($parts) - min($parts) <= 1);

        Classify::cover($totalFen % $count !== 0, 'remainder spread over the first parts', 5.0);
        Classify::cover($totalFen % $count === 0, 'exact division', 5.0);
        Classify::when($count === $totalFen, 'tight envelope');
    }

    /** @return iterable<string, array{int}> */
    public static function evenSplitDistributesTheRemainderExamples(): iterable
    {
        yield 'minimal envelope' => [1];
        yield 'two fen' => [2];
        yield 'upper edge of the range' => [100_000];
    }
}
