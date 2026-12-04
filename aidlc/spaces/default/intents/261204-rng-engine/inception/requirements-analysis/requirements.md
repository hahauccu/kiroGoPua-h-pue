# Requirements Document：rng-engine

> AI-DLC intent：`aidlc/spaces/default/intents/261204-rng-engine/`（正本）
> Kiro spec 鏡像：`.kiro/specs/rng-engine/requirements.md`
> 決定來源：`requirements-analysis-questions.md`（Q1–Q5，Kiro 代為決定）

## Introduction

提供全站唯一的亂數來源。正式環境使用 CSPRNG（`Random\Engine\Secure`）；測試使用固定 seed 的引擎，讓 property-based test 的失敗可以重現。擲筊、抽籤等規則類別只依賴這個介面。

## Glossary

- **RandomSource**：`App\Domain\Random\RandomSource` 介面。
- **正式引擎**：`App\Domain\Random\SecureRandomSource`。
- **測試引擎**：`Tests\Support\SeededRandomSource`（只存在於 `tests/`）。
- **forAll**：`tests/Support/Property.php` 的 property-based test 輔助函式。

## Requirements

### Requirement 1：介面與正式引擎

**User Story:** 身為開發者，我要一個可注入的亂數介面，讓規則類別不必知道亂數從哪裡來。

#### Acceptance Criteria

1. `RNG-REQ-001` THE 系統 SHALL 提供 `RandomSource::int(int $min, int $max): int`，回傳 `min` 到 `max`（含兩端）之間的整數。
2. `RNG-REQ-002` THE 服務容器 SHALL 在所有環境把 `RandomSource` 解析為單例的 `SecureRandomSource`，其內部使用 `Random\Randomizer` 與 `Random\Engine\Secure`。
3. `RNG-REQ-003` FOR ANY `min ≤ max`（範圍 −2³¹ 到 2³¹−1）, THE `int()` SHALL 回傳介於 `[min, max]` 的值（正式引擎與測試引擎皆同）。
4. `RNG-REQ-004` IF `min > max`, THEN THE `int()` SHALL 丟出 `InvalidArgumentException`。

### Requirement 2：可重現的測試引擎

**User Story:** 身為開發者，我要 property-based test 失敗時能用同一個 seed 重現。

#### Acceptance Criteria

1. `RNG-REQ-005` FOR ANY seed, THE 兩個以同一 seed 建立的 `SeededRandomSource` SHALL 產生完全相同的序列。
2. `RNG-REQ-006` THE `app/` 目錄 SHALL NOT 使用任何可設定 seed 的引擎（`Mt19937`、`PcgOneseq128XslRr64`、`Xoshiro256StarStar`）。

### Requirement 3：防止繞過

**User Story:** 身為評審，我要確定沒有任何程式偷偷用別的亂數。

#### Acceptance Criteria

1. `RNG-REQ-007` THE `app/` 中 `App\Domain\Random` 以外的程式碼 SHALL NOT 呼叫 `rand`、`mt_rand`、`random_int`、`random_bytes`、`array_rand`、`shuffle`、`str_shuffle`、`lcg_value`、`mt_srand`、`srand`，也 SHALL NOT 使用 `Random\Randomizer`。

### Requirement 4：品質

**User Story:** 身為參賽者，我要證明正式引擎的分布是均勻的，而且 PBT 工具本身可靠。

#### Acceptance Criteria

1. `RNG-REQ-008` WHEN 對正式引擎抽 100,000 次 `int(0, 9)`, THE 卡方統計量 SHALL 低於自由度 9、顯著水準 1e-6 的臨界值。
2. `RNG-REQ-009` IF 某個 property 在 `forAll` 中失敗, THEN THE `forAll` SHALL 回報使用的 seed、第幾次與輸入值；WHEN 設定環境變數 `PBT_SEED`, THE `forAll` SHALL 使用該 seed，產生相同的輸入。
