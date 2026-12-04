# Requirements Document：moon-block-throw

> AI-DLC intent：`aidlc/spaces/default/intents/261204-moon-block-throw/`（正本）
> Kiro spec 鏡像：`.kiro/specs/moon-block-throw/requirements.md`
> 依據：D-08（199 : 199 : 2）、D-09（立筊）、Q1–Q4（Kiro 代為決定）

## Introduction

擲筊規則：兩片筊各自獨立落地，依組合判定聖筊、笑筊、陰筊、立筊。亂數只來自 `RandomSource`。

## Glossary

- **落地狀態**（`BlockFace`）：平面朝上 `flat`、凸面朝上 `round`、立起 `standing`。
- **結果**（`ThrowOutcome`）：`sheng` 聖筊、`xiao` 笑筊、`yin` 陰筊、`li` 立筊。

## Requirements

### Requirement 1：單片筊

**User Story:** 身為參賽者，我要擲筊的機率依照自然機率模型，可以被精確驗證。

#### Acceptance Criteria

1. `THROW-REQ-001` WHEN 擲一片筊, THE 系統 SHALL 呼叫一次 `RandomSource::int(0, 399)`，0–198 為 `flat`、199–397 為 `round`、398–399 為 `standing`。
2. `THROW-REQ-002` WHEN 擲一次筊, THE 系統 SHALL 依序擲左、右兩片，恰好呼叫 `RandomSource` 兩次。

### Requirement 2：組合判定

**User Story:** 身為使用者，我要看到符合傳統的結果。

#### Acceptance Criteria

1. `THROW-REQ-003` IF 任一片為 `standing`, THEN THE 結果 SHALL 為 `li`。
2. `THROW-REQ-004` WHEN 一片 `flat`、一片 `round`, THE 結果 SHALL 為 `sheng`。
3. `THROW-REQ-005` WHEN 兩片都是 `flat`, THE 結果 SHALL 為 `xiao`；WHEN 兩片都是 `round`, THE 結果 SHALL 為 `yin`。
4. `THROW-REQ-006` FOR ANY 兩片落地狀態, THE 判定 SHALL 恰好給出一種結果，且與左右順序無關。

### Requirement 3：結果的意義

#### Acceptance Criteria

1. `THROW-REQ-007` THE `sheng` SHALL 是唯一算成功的結果；THE `li` SHALL 是唯一不消耗抽籤次數的結果。
2. `THROW-REQ-008` THE 每次擲筊 SHALL 回傳左右兩片的落地狀態與結果，供前端動畫播放。

### Requirement 4：機率

#### Acceptance Criteria

1. `THROW-REQ-009` THE 由權重窮舉 400 × 400 種組合得出的精確機率 SHALL 為：聖筊 79,202 / 160,000（49.50125%）、笑筊與陰筊各 39,601 / 160,000（24.750625%）、立筊 1,596 / 160,000（0.9975%）。
2. `THROW-REQ-010` WHEN 以正式引擎擲 100,000 次, THE 四種結果的卡方統計量 SHALL 低於自由度 3、顯著水準 1e-6 的臨界值。
