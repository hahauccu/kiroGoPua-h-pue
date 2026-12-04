# Requirements Document：ritual-session

> AI-DLC intent：`aidlc/spaces/default/intents/261204-ritual-session/`（正本：`inception/requirements-analysis/requirements.md`，與本檔內容相同）
> 依據：D-05、D-06、D-07、D-09；Q1–Q4（Kiro 代為決定）
> 測試：`tests/Unit/Ritual/RitualStateTest.php`、`RitualStateMachineTest.php`（PBT）、`tests/Feature/Ritual/RitualSessionTest.php`

## Introduction

求籤一輪的狀態機：開始 → 抽籤 → 擲筊 → 聖筊確認或失敗，最多抽 3 次。結果只由伺服器的 `StickDraw` 與 `MoonBlocks` 產生；狀態存在伺服器端 session。

## Glossary

- **階段**（`RitualPhase`）：`idle` 尚未開始、`meditating` 默想中、`awaiting_throw` 已抽籤待擲筊、`failed` 擲筊失敗但還有次數、`confirmed` 聖筊確認、`exhausted` 3 次用完。
- **抽籤次數**（`draws`）：這一輪已經抽了幾支籤。

## Requirements

### Requirement 1：開始與抽籤

#### Acceptance Criteria

1. `RITE-REQ-001` WHEN 使用者開始一輪, THE 系統 SHALL 進入 `meditating`，抽籤次數為 0，清除上一輪的籤與擲筊結果。
2. `RITE-REQ-002` WHILE 階段為 `meditating` 或 `failed`, WHEN 使用者抽籤, THE 系統 SHALL 以 `StickDraw` 抽一支籤、抽籤次數加 1，並進入 `awaiting_throw`。
3. `RITE-REQ-003` THE 抽籤次數 SHALL 永遠不超過 3。

### Requirement 2：擲筊

#### Acceptance Criteria

1. `RITE-REQ-004` WHILE 階段為 `awaiting_throw`, WHEN 使用者擲筊, THE 系統 SHALL 以 `MoonBlocks` 擲一次並記錄結果。
2. `RITE-REQ-005` WHEN 結果為聖筊, THE 系統 SHALL 進入 `confirmed`，保留這支籤與確認時間。
3. `RITE-REQ-006` WHEN 結果為立筊, THE 系統 SHALL 維持 `awaiting_throw`，籤與抽籤次數不變。
4. `RITE-REQ-007` WHEN 結果為笑筊或陰筊, THE 系統 SHALL 在抽籤次數小於 3 時進入 `failed`，等於 3 時進入 `exhausted`。

### Requirement 3：開籤的條件

#### Acceptance Criteria

1. `RITE-REQ-008` FOR ANY 操作順序, THE 系統 SHALL 只在最近一次擲筊為聖筊（階段 `confirmed`）時提供可開的籤；其他階段都沒有可開的籤。
2. `RITE-REQ-009` FOR ANY 操作順序, THE 籤號 SHALL 只在抽籤時改變。

### Requirement 4：不允許的操作

#### Acceptance Criteria

1. `RITE-REQ-010` IF 使用者在目前階段做不允許的操作（例如未抽籤就擲筊、`confirmed` 或 `exhausted` 後再抽籤、`idle` 時擲筊）, THEN THE 系統 SHALL 丟出 `InvalidRitualAction`，狀態不變，也不呼叫任何亂數。
2. `RITE-REQ-011` WHEN 使用者離開, THE 系統 SHALL 回到 `idle`。

### Requirement 5：保存

#### Acceptance Criteria

1. `RITE-REQ-012` THE 狀態 SHALL 存在伺服器端 Laravel session，重新整理頁面後仍保留（D-07）。
2. `RITE-REQ-013` IF session 裡的狀態資料不完整或不一致, THEN THE 系統 SHALL 視為 `idle`。
