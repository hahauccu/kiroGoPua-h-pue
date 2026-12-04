# Requirements Document：fortune-reveal

> AI-DLC intent：`aidlc/spaces/default/intents/261204-fortune-reveal/`（正本：`inception/requirements-analysis/requirements.md`，與本檔內容相同）
> 依據：D-11、D-14、D-19、D-27、RITE-REQ-008；Q1–Q4（Kiro 代為決定）
> 測試：`tests/Feature/Ritual/FortuneRevealTest.php`（含 REVL-REQ-005 的 property-based test）

## Introduction

聖筊確認後，從籤詩櫃取出這支籤的籤詩：原詩、吉凶、英譯與中英解籤。沒有確認的 session 拿不到任何內容。

## Requirements

### Requirement 1：取得籤詩

#### Acceptance Criteria

1. `REVL-REQ-001` WHILE 階段為 `confirmed`, WHEN 前端以 GET 請求 `/ritual/fortune`, THE 系統 SHALL 回傳 session 中這支籤的籤詩。
2. `REVL-REQ-002` THE 籤詩 JSON SHALL 包含 `number`、`ganzhi`、`label`、`lines`（4 句）、`variants`、`grade`（`zh`、`en`）、`verdict`（`key`、`zh`、`en`）、`translation`（4 句英文）、`explanation`（`zh`、`en`）、`source`、`reviewed`。
3. `REVL-REQ-003` THE 籤詩內容 SHALL 來自 `PoemCatalog`，籤號等於 session 中確認的籤號，前端無法指定籤號。

### Requirement 2：沒有聖筊就沒有籤詩

#### Acceptance Criteria

1. `REVL-REQ-004` IF 階段不是 `confirmed`, THEN THE 系統 SHALL 回 409 與目前狀態，且回應不含任何籤詩內容。
2. `REVL-REQ-005` FOR ANY 操作順序, THE `/ritual/fortune` SHALL 只在階段為 `confirmed` 時回 200，且回傳的籤號等於狀態中的籤號。
3. `REVL-REQ-006` IF 確認的籤在目錄中不是已發布, THEN THE 系統 SHALL 回 404 與錯誤訊息，不含任何籤詩內容。

### Requirement 3：回應

#### Acceptance Criteria

1. `REVL-REQ-007` THE 回應 SHALL 帶 `Cache-Control: no-store`。
2. `REVL-REQ-008` THE 路由 SHALL 名為 `ritual.fortune`，並套用 `throttle:ritual`。
