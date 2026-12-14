# rasuvaeff/hongbao

[![Latest Stable Version](https://poser.pugx.org/rasuvaeff/hongbao/v)](https://packagist.org/packages/rasuvaeff/hongbao)
[![Total Downloads](https://poser.pugx.org/rasuvaeff/hongbao/downloads)](https://packagist.org/packages/rasuvaeff/hongbao)
[![Build](https://github.com/rasuvaeff/hongbao/actions/workflows/build.yml/badge.svg)](https://github.com/rasuvaeff/hongbao/actions/workflows/build.yml)
[![Static analysis](https://github.com/rasuvaeff/hongbao/actions/workflows/static-analysis.yml/badge.svg)](https://github.com/rasuvaeff/hongbao/actions/workflows/static-analysis.yml)
[![Psalm level](https://img.shields.io/badge/psalm-level_1-blue.svg)](https://github.com/rasuvaeff/hongbao/actions/workflows/static-analysis.yml)
[![PHP](https://img.shields.io/packagist/dependency-v/rasuvaeff/hongbao/php)](https://packagist.org/packages/rasuvaeff/hongbao)
[![License](https://img.shields.io/badge/license-BSD--3--Clause-blue.svg)](LICENSE.md)

[English version](README.md) · [中文](README.zh.md)

Разбиение «красного конверта» (红包, hongbao) в стиле WeChat для PHP: одна
сумма превращается в N случайных частей «счастливых денег» с гарантией
точной суммы. Чистая целочисленная арифметика в фэнях (分), без
runtime-зависимостей, по умолчанию — криптографически стойкий источник
случайности.

Написан в декабре 2026, пока автор путешествовал по Китаю — маленький
памятник стране, превратившей красный конверт в национальный цифровой
ритуал.

> Используете AI-ассистента? [llms.txt](llms.txt) — компактный API-справочник, которым можно поделиться с моделью.

## Требования

- PHP 8.3+
- Без runtime-зависимостей

## Установка

```bash
composer require rasuvaeff/hongbao
```

## Использование

### Счастливые деньги (拼手气红包)

```php
use Rasuvaeff\Hongbao\LuckyMoneySplitter;
use Rasuvaeff\Hongbao\RedEnvelope;

// 88.88 CNY (8 888 фэней) на 8 человек
$envelope = new RedEnvelope(totalFen: 8_888, count: 8);

$parts = (new LuckyMoneySplitter())->split($envelope);
// [1234, 87, 2591, ...] — случайно, в сумме ровно 8 888 фэней
```

Каждое «выдёргивание» равномерно на `[1, 2 × ⌊остаток / оставшиеся части⌋ − 1]`,
а последняя часть забирает остаток — метод «удвоенного среднего»
(二倍均值法), прославленный WeChat. Математическое ожидание каждого
выдёргивания равно текущему среднему, поэтому разбиение честно в ожидании, а
тот, кто хватает первым, в выигрыше.

### Равное разбиение (普通红包)

```php
use Rasuvaeff\Hongbao\EvenSplitter;
use Rasuvaeff\Hongbao\RedEnvelope;

$parts = (new EvenSplitter())->split(new RedEnvelope(totalFen: 1_000, count: 3));
// [334, 333, 333] — равные части, остаток первым частям
```

Детерминированно: никакой случайности, один и тот же конверт всегда
делится одинаково.

### Воспроизводимые разбиения

```php
use Rasuvaeff\Hongbao\LuckyMoneySplitter;
use Random\Engine\Mt19937;
use Random\Randomizer;

$splitter = new LuckyMoneySplitter(new Randomizer(new Mt19937(2026)));
// тот же seed — те же части; удобно для фикстур и golden-тестов
```

Разделитель по умолчанию использует движок, который PHP считает
криптографически стойким.

## Гарантии

Оба разделителя соблюдают контракт конверта на любом входе:

| Гарантия | Детали |
|---|---|
| Точная сумма | Части в сумме дают ровно общий объём, в целых фэнях |
| Число частей | Возвращается ровно `count()` частей |
| Минимальная часть | Каждая часть не меньше 1 фэня |
| Максимальная часть | Каждая часть не больше `total − count + 1` фэней |
| Без float | Суммы — целые; гарантия точной суммы на этом и держится |

Отказ `RedEnvelope` при `count > total` — часть контракта: каждая часть
красного конверта обязана стоить хотя бы 1 фэнь.

## API

### RedEnvelope

| Метод | Возвращает | Описание |
|---|---|---|
| `new RedEnvelope(totalFen: 8_888, count: 8)` | `self` | Сумма в фэнях и число частей; `count` не должен превышать `totalFen` |
| `getTotalFen()` | `int` | Общая сумма в фэнях |
| `getCount()` | `int` | Число частей |
| `withTotalFen(200)` | `self` | Новый конверт с другой суммой, с повторной валидацией |
| `withCount(10)` | `self` | Новый конверт с другим числом частей, с повторной валидацией |

Невалидный вход бросает `InvalidArgumentException` с сообщением,
называющим нарушенное ограничение.

### EnvelopeSplitter

| Класс | Описание |
|---|---|
| `LuckyMoneySplitter` | Случайные части методом удвоенного среднего; принимает внедряемый `\Random\Randomizer`, `withRandomizer()` заменяет его |
| `EvenSplitter` | Равные части, неделимый остаток по 1 фэню — первым частям |

Оба реализуют интерфейс `EnvelopeSplitter`:

```php
interface EnvelopeSplitter
{
    /** @return list<int> Одна запись на часть, каждая не меньше 1 фэня, в сумме — общий объём конверта. */
    public function split(RedEnvelope $envelope): array;
}
```

## Безопасность

- Источник случайности по умолчанию — движок, который PHP считает
  криптографически стойким: части непредсказуемы по предыдущим разбиениям.
- Ни сети, ни состояния, ни runtime-зависимостей.
- Пакет делит целые числа; это не журнал и не платёжная система. Стройте
  настоящий учёт поверх него, прежде чем двигать реальные деньги.

## Примеры

См. [examples/](examples/):

- [examples/basic.php](examples/basic.php) — «счастливое» разбиение с частью 手气王 (лучший улов)
- [examples/even.php](examples/even.php) — равное разбиение
- [examples/seeded.php](examples/seeded.php) — воспроизводимые разбиения на засеянном движке

## Разработка

```bash
composer build        # validate + normalize + require-checker + cs + psalm + test
composer mutation     # мутационное тестирование (нужен pcov)
composer bench        # бенчмарки
```

## Лицензия

BSD-3-Clause. См. [LICENSE.md](LICENSE.md).
