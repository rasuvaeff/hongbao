# rasuvaeff/hongbao

[![Latest Stable Version](https://poser.pugx.org/rasuvaeff/hongbao/v)](https://packagist.org/packages/rasuvaeff/hongbao)
[![Total Downloads](https://poser.pugx.org/rasuvaeff/hongbao/downloads)](https://packagist.org/packages/rasuvaeff/hongbao)
[![Build](https://github.com/rasuvaeff/hongbao/actions/workflows/build.yml/badge.svg)](https://github.com/rasuvaeff/hongbao/actions/workflows/build.yml)
[![Static analysis](https://github.com/rasuvaeff/hongbao/actions/workflows/static-analysis.yml/badge.svg)](https://github.com/rasuvaeff/hongbao/actions/workflows/static-analysis.yml)
[![Psalm level](https://img.shields.io/badge/psalm-level_1-blue.svg)](https://github.com/rasuvaeff/hongbao/actions/workflows/static-analysis.yml)
[![PHP](https://img.shields.io/packagist/dependency-v/rasuvaeff/hongbao/php)](https://packagist.org/packages/rasuvaeff/hongbao)
[![License](https://img.shields.io/badge/license-BSD--3--Clause-blue.svg)](LICENSE.md)

[English](README.md) · [Русская версия](README.ru.md)

微信风格的红包（hongbao）拆分：把一个金额随机拆成 N 份「拼手气」红包，
并保证总额分毫不差。纯整数「分」运算，无运行时依赖，默认使用密码学
安全的随机源。

2026 年 12 月，作者在中国旅行期间写下这个包——献给把红包变成全民
数字仪式的那个小小纪念。

> 在用 AI 编程助手？[llms.txt](llms.txt) 是一份可以直接分享给模型的紧凑 API 参考。

## 环境要求

- PHP 8.3+
- 无运行时依赖

## 安装

```bash
composer require rasuvaeff/hongbao
```

## 用法

### 拼手气红包

```php
use Rasuvaeff\Hongbao\LuckyMoneySplitter;
use Rasuvaeff\Hongbao\RedEnvelope;

// 88.88 元（8 888 分）发给 8 个人
$envelope = new RedEnvelope(totalFen: 8_888, count: 8);

$parts = (new LuckyMoneySplitter())->split($envelope);
// [1234, 87, 2591, ...] — 随机，总和恰好 8 888 分
```

每次抽取在 `[1, 2 × ⌊剩余金额 / 剩余人数⌋ − 1]` 上均匀分布，最后一份
拿走全部剩余——这就是微信发扬光大的「二倍均值法」。每次抽取的期望
值等于当前平均值，所以拆分在期望意义上公平，而先抢的人占优势。

### 普通红包

```php
use Rasuvaeff\Hongbao\EvenSplitter;
use Rasuvaeff\Hongbao\RedEnvelope;

$parts = (new EvenSplitter())->split(new RedEnvelope(totalFen: 1_000, count: 3));
// [334, 333, 333] — 均分，余数给前几份
```

确定性：没有随机性，同一个红包永远拆成同样的结果。

### 可复现的拆分

```php
use Rasuvaeff\Hongbao\LuckyMoneySplitter;
use Random\Engine\Mt19937;
use Random\Randomizer;

$splitter = new LuckyMoneySplitter(new Randomizer(new Mt19937(2026)));
// 相同的种子 — 相同的拆分；适合固定数据（fixtures）和 golden 测试
```

默认的拆分器使用 PHP 认为密码学安全的引擎。

## 保证

两个拆分器对任意输入都遵守红包契约：

| 保证 | 说明 |
|---|---|
| 精确总额 | 各部分之和**恰好**等于总额，以整数「分」计 |
| 份数 | 恰好返回 `count()` 份 |
| 最小金额 | 每份至少 1 分 |
| 最大金额 | 每份至多 `total − count + 1` 分 |
| 不用浮点 | 金额都是整数；精确总额的保证正建立在此之上 |

`RedEnvelope` 在 `count > total` 时拒绝构造是契约的一部分：红包的每一
份都至少要值 1 分。

## API

### RedEnvelope

| 方法 | 返回 | 说明 |
|---|---|---|
| `new RedEnvelope(totalFen: 8_888, count: 8)` | `self` | 金额（分）与份数；`count` 不得超过 `totalFen` |
| `getTotalFen()` | `int` | 总金额（分） |
| `getCount()` | `int` | 份数 |
| `withTotalFen(200)` | `self` | 换总额的新红包，重新校验 |
| `withCount(10)` | `self` | 换份数的新红包，重新校验 |

非法输入抛出 `InvalidArgumentException`，消息指明违反的约束。

### EnvelopeSplitter

| 类 | 说明 |
|---|---|
| `LuckyMoneySplitter` | 二倍均值法的随机拆分；可注入 `\Random\Randomizer`，`withRandomizer()` 替换 |
| `EvenSplitter` | 均分，1 分的余数分给前几份 |

两者都实现 `EnvelopeSplitter` 接口：

```php
interface EnvelopeSplitter
{
    /** @return list<int> 每份一条，每份至少 1 分，总和等于红包总额。 */
    public function split(RedEnvelope $envelope): array;
}
```

## 安全性

- 默认随机源是 PHP 认为密码学安全的引擎——无法从之前的拆分预测后续
  拆分。
- 无网络、无状态、无运行时依赖。
- 本包只拆分整数；它不是账本，也不是支付系统。真实资金流转之前，
  请在其之上建立真正的记账。

## 示例

见 [examples/](examples/)：

- [examples/basic.php](examples/basic.php) — 拼手气拆分，标出手气王
- [examples/even.php](examples/even.php) — 均分
- [examples/seeded.php](examples/seeded.php) — 用固定种子的引擎做可复现拆分

## 开发

```bash
composer build        # validate + normalize + require-checker + cs + psalm + test
composer mutation     # 变异测试（需要 pcov）
composer bench        # 基准测试
```

## 许可证

BSD-3-Clause。见 [LICENSE.md](LICENSE.md)。
