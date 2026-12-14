# AGENTS.md — hongbao

Guidance for AI agents working on this package. Read before changing code.

## What this is

`rasuvaeff/hongbao` splits a WeChat-style red envelope (红包) into per-part
amounts in integer fen. The public API is three types plus one interface in
the `Rasuvaeff\Hongbao` namespace: `RedEnvelope` (immutable amount + part
count, validated in the constructor), `LuckyMoneySplitter` (random
double-the-average split over an injected `\Random\Randomizer`), `EvenSplitter`
(deterministic equal split), and the `EnvelopeSplitter` interface both
splitters implement. No runtime dependencies.

## Golden rules

1. **Verification is mandatory.** Never claim "done" without a fresh green
   `composer build`. "Should work" does not count.
2. **No suppressions.** No `@psalm-suppress`, no baseline. Fix the root cause.
3. **Amounts are integer fen, never floats.** The exact-sum guarantee (parts
   sum to the total exactly, each part at least 1 fen, each at most
   `total - count + 1`) relies on integer arithmetic end to end. Changing the
   fen-only contract, the `count <= totalFen` constraint, or the draw bound
   `2 × intdiv(remaining, partsLeft) - 1` is a **major** version bump — these
   are observable contracts, not implementation details.
4. **Preserve the public contract.** Update README (all three languages) +
   llms.txt + tests with any API change.

## Commands

No PHP/Composer on the host — run in Docker via the `composer:2` image.

```bash
docker run --rm -v "$PWD":/app -w /app composer:2 composer build
docker run --rm -v "$PWD":/app -w /app composer:2 composer cs:fix
docker run --rm -v "$PWD":/app -w /app composer:2 composer psalm
docker run --rm -v "$PWD":/app -w /app composer:2 composer test
docker run --rm -v "$PWD":/app -w /app composer:2 composer release-check
```

Or with Make:

```bash
make build
make cs-fix
make psalm
make test
make test-coverage
make mutation
make release-check
```

`composer.lock` is gitignored (library).
`make test-coverage` and `make mutation` bootstrap `pcov` inside the
`composer:2` container because the base image has no coverage driver.

## Invariants & gotchas

- **The draw bound is what makes the contract provable.** Every draw is
  uniform over `[1, 2 × intdiv(remaining, partsLeft) - 1]`; with
  `total >= count` this keeps `remaining >= partsLeft` inductively, so the
  last part is always at least 1 fen. The bound must be computed as
  `2 * intdiv(...)` — never `intdiv(2 * $remaining, ...)` — so the product
  cannot overflow past `PHP_INT_MAX` on huge envelopes.
- **The tight-envelope test is the deterministic mutant killer.** When
  `total == count` the bound collapses to exactly 1, so *any* engine must
  produce all ones; a bound even one fen wider lets a draw of 2 through and
  breaks the sum. Keep it, and keep it running many iterations (fresh
  randomness each time), when touching `split()`.
- **One split advances the injected Randomizer's state.** Two `split()` calls
  on the same splitter draw different values even with a seeded engine —
  reproducibility tests must use two fresh splitters with the same seed, not
  two calls on one splitter (see `examples/seeded.php` for the same trap).
- `\Random\Randomizer` is final: it cannot be spied or subclassed in tests.
  Observe draw bounds through output (tight envelopes, seeded splits), not
  through doubles.
- Mutation runs in CI (`composer mutation`, `minMsi` in `infection.json5`),
  not in the local `composer build` gate — a green local build is not proof
  MSI holds.
- Property tests use in-body `Gen::draw()` for the dependent `count` (it must
  stay `<= totalFen`): construct the pair, never filter it through
  `Assume`. Keep the corpus steps in `build.yml` — a falsified property
  writes its counterexample to `build/property-db` and the save step must
  run even on a red job.
- Code: `declare(strict_types=1)`, `final readonly class`, `#[\Override]`,
  explicit types.
- `examples/` is part of the public contract: keep scripts runnable and update
  `examples/README.md` when example usage changes.
- **CI workflows are SHA-pinned.** Every `uses:` in `.github/workflows/*.yml`
  references a 40-char commit SHA with a `# vN` trailing comment
  (e.g. `actions/checkout@<sha> # v4`). Never revert to floating `@vN` tags.
  Updates go through Dependabot, which bumps the SHA and preserves the comment.
  Workflows also carry `permissions: { contents: read }` at workflow level and
  `persist-credentials: false` on every `actions/checkout` step. Verify with
  `zizmor --persona=auditor .github/` — must report no `unpinned-uses`,
  `excessive-permissions`, or `artipacked` findings.

## When you finish

- Update `README.md`, `README.ru.md` **and `README.zh.md`** (all three
  languages, same commit; and `examples/` if usage changed); update
  `CHANGELOG.md` when releasing.
- Re-run `composer build`; if the change affects public API or release
  safety, also run `make release-check`. Paste the output.
