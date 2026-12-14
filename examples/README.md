# Examples

Runnable scripts demonstrating `rasuvaeff/hongbao`.

Install dependencies first, then run a script with PHP:

```bash
composer install
php examples/basic.php
```

Or in Docker (no PHP on the host):

```bash
docker run --rm -v "$PWD":/app -w /app composer:2 php examples/basic.php
```

| Script | Shows | Needs server? |
|---|---|---|
| `basic.php` | A lucky split of 88.88 CNY between 8 people, with the 手气王 (best-luck) part | no |
| `even.php` | An even split with the one-fen remainder on the first parts | no |
| `seeded.php` | Reproducible splits: same seed, same parts | no |
