# Requirements Document：stick-draw

> AI-DLC intent：`aidlc/spaces/default/intents/261204-stick-draw/`（正本）
> Kiro spec 鏡像：`.kiro/specs/stick-draw/requirements.md`
> 依據：Q1–Q2（Kiro 代為決定）、poem-format steering 的干支規則

## Introduction

從籤筒抽一支籤（1–60），並提供籤號對應的干支與中文標示。

## Requirements

### Requirement 1：抽籤

#### Acceptance Criteria

1. `DRAW-REQ-001` WHEN 抽籤, THE 系統 SHALL 呼叫一次 `RandomSource::int(1, 60)` 決定籤號。
2. `DRAW-REQ-002` FOR ANY 亂數序列, THE 抽到的籤號 SHALL 介於 1 到 60。
3. `DRAW-REQ-003` WHEN 以正式引擎抽 120,000 次, THE 60 個籤號的卡方統計量 SHALL 低於自由度 59、顯著水準 1e-6 的臨界值。

### Requirement 2：籤的標示

#### Acceptance Criteria

1. `DRAW-REQ-004` THE 第 n 首的干支 SHALL 為：天干第 ⌊(n−1)/6⌋ 個；陽干配子寅辰午申戌、陰干配丑卯巳未酉亥的第 (n−1) mod 6 個。
2. `DRAW-REQ-005` THE 60 個籤號 SHALL 對應 60 組互不相同的干支，且第 1、6、11、14、60 首依序為甲子、甲戌、乙酉、丙寅、癸亥。
3. `DRAW-REQ-006` IF 籤號不在 1–60, THEN THE 系統 SHALL 丟出 `InvalidArgumentException`。
4. `DRAW-REQ-007` THE 籤 SHALL 提供中文數字（一 … 六十）與「第X首」標籤，例如 3 → 「第三首」、27 → 「第二十七首」。
5. `DRAW-REQ-008` FOR ANY 籤號, THE 干支的天干與地支 SHALL 同屬陰或同屬陽（傳統六十甲子組合的必要條件）。
