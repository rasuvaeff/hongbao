# rasuvaeff/hongbao

[![Latest Stable Version](https://poser.pugx.org/rasuvaeff/hongbao/v)](https://packagist.org/packages/rasuvaeff/hongbao)
[![Total Downloads](https://poser.pugx.org/rasuvaeff/hongbao/downloads)](https://packagist.org/packages/rasuvaeff/hongbao)
[![Build](https://github.com/rasuvaeff/hongbao/actions/workflows/build.yml/badge.svg)](https://github.com/rasuvaeff/hongbao/actions/workflows/build.yml)
[![Static analysis](https://github.com/rasuvaeff/hongbao/actions/workflows/static-analysis.yml/badge.svg)](https://github.com/rasuvaeff/hongbao/actions/workflows/static-analysis.yml)
[![Psalm level](https://img.shields.io/badge/psalm-level_1-blue.svg)](https://github.com/rasuvaeff/hongbao/actions/workflows/static-analysis.yml)
[![PHP](https://img.shields.io/packagist/dependency-v/rasuvaeff/hongbao/php)](https://packagist.org/packages/rasuvaeff/hongbao)
[![License](https://img.shields.io/badge/license-BSD--3--Clause-blue.svg)](LICENSE.md)

[Русская версия](README.ru.md) · [中文](README.zh.md)

WeChat-style red envelope (红包, hongbao) splitting for PHP: turn one amount
into N random lucky-money parts with an exact-sum guarantee. Pure integer
arithmetic in fen (分), no runtime dependencies, a cryptographically secure
random source by default.

Written in December 2026, while the author was travelling in China — a small
monument to the country that turned the red envelope into a national digital
ritual.

> Using an AI coding assistant? [llms.txt](llms.txt) contains a compact API reference you can share with the model.

## Requirements

- PHP 8.3+
- No runtime dependencies

## Installation

```bash
composer require rasuvaeff/hongbao
```

## Usage

### Lucky money (拼手气红包)

```php
use Rasuvaeff\Hongbao\LuckyMoneySplitter;
use Rasuvaeff\Hongbao\RedEnvelope;

// 88.88 CNY (8 888 fen) for 8 people
$envelope = new RedEnvelope(totalFen: 8_888, count: 8);

$parts = (new LuckyMoneySplitter())->split($envelope);
// [1234, 87, 2591, ...] — random, sums to 8 888 fen exactly
```

Every draw is uniform over `[1, 2 × ⌊remaining / parts left⌋ − 1]` and the
last part takes the rest — the double-the-average method (二倍均值法) WeChat
made famous. Expected value of every draw equals the current average, so the
split is fair in expectation, and grabbing early is an advantage.

### Even split (普通红包)

```php
use Rasuvaeff\Hongbao\EvenSplitter;
use Rasuvaeff\Hongbao\RedEnvelope;

$parts = (new EvenSplitter())->split(new RedEnvelope(totalFen: 1_000, count: 3));
// [334, 333, 333] — equal parts, the remainder on the first parts
```

Deterministic: no randomness, the same envelope always splits the same way.

### Reproducible splits

```php
use Rasuvaeff\Hongbao\LuckyMoneySplitter;
use Random\Engine\Mt19937;
use Random\Randomizer;

$splitter = new LuckyMoneySplitter(new Randomizer(new Mt19937(2026)));
// same seed — same parts; useful for fixtures and golden tests
```

The default splitter uses the engine PHP considers cryptographically secure.

## Guarantees

Both splitters uphold the envelope contract for any input:

| Guarantee | Detail |
|---|---|
| Exact sum | The parts sum to the total **exactly**, in integer fen |
| Part count | Exactly `count()` parts are returned |
| Minimum part | Every part is at least 1 fen |
| Maximum part | Every part is at most `total − count + 1` fen |
| No floats | Amounts are integers; the exact-sum guarantee relies on it |

A `RedEnvelope` rejecting `count > total` is part of the contract: every part
of a red envelope must be worth at least 1 fen.

## API

### RedEnvelope

| Method | Returns | Description |
|---|---|---|
| `new RedEnvelope(totalFen: 8_888, count: 8)` | `self` | Amount in fen and part count; `count` must not exceed `totalFen` |
| `getTotalFen()` | `int` | Total amount in fen |
| `getCount()` | `int` | Number of parts |
| `withTotalFen(200)` | `self` | New envelope with a different total, revalidated |
| `withCount(10)` | `self` | New envelope with a different count, revalidated |

Invalid input throws `InvalidArgumentException` with a message naming the
violated constraint.

### EnvelopeSplitter

| Class | Description |
|---|---|
| `LuckyMoneySplitter` | Random parts via the double-the-average method; accepts an injected `\Random\Randomizer`, `withRandomizer()` replaces it |
| `EvenSplitter` | Equal parts with the one-fen remainder spread over the first parts |

Both implement the `EnvelopeSplitter` interface:

```php
interface EnvelopeSplitter
{
    /** @return list<int> One entry per part, each at least 1 fen, summing to the envelope total. */
    public function split(RedEnvelope $envelope): array;
}
```

## Security

- The default random source is the engine PHP considers cryptographically
  secure — parts are not predictable from previous splits.
- No network, no state, no runtime dependencies.
- The package splits integers; it is not a ledger or a payment system. Use
  real accounting on top of it before moving actual money.

## Examples

See [examples/](examples/):

- [examples/basic.php](examples/basic.php) — a lucky split with the 手气王 (best-luck) part
- [examples/even.php](examples/even.php) — an even split
- [examples/seeded.php](examples/seeded.php) — reproducible splits with a seeded engine

## Development

```bash
composer build        # validate + normalize + require-checker + cs + psalm + test
composer mutation     # mutation testing (needs pcov)
composer bench        # benchmarks
```

## License

BSD-3-Clause. See [LICENSE.md](LICENSE.md).
