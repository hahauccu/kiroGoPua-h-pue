# Requirements Document：ritual-http

> AI-DLC intent：`aidlc/spaces/default/intents/261204-ritual-http/`（正本：`inception/requirements-analysis/requirements.md`，與本檔內容相同）
> 依據：D-07、D-19、ritual-rules「永遠不要 1、2」；Q1–Q4（Kiro 代為決定）
> 測試：`tests/Feature/Ritual/RitualHttpTest.php`（含 HTTP-REQ-005 的 property-based test）

## Introduction

把 ritual-session 的狀態機做成 JSON 端點。前端只送出「動作」，伺服器決定結果並回傳；前端送來的任何資料都不影響結果。

## Requirements

### Requirement 1：端點

#### Acceptance Criteria

1. `HTTP-REQ-001` WHEN 前端以 GET 請求 `/ritual`, THE 系統 SHALL 回傳目前狀態。
2. `HTTP-REQ-002` WHEN 前端以 POST 請求 `/ritual/start`、`/ritual/draw`、`/ritual/throw`、`/ritual/leave`, THE 系統 SHALL 執行對應的動作、存回 session，並回傳新的狀態。
3. `HTTP-REQ-003` THE 狀態 JSON SHALL 包含 `phase`、`draws`、`draws_left`、`max_draws`、`can_draw`、`can_throw`、`stick`（`number`、`ganzhi`、`label` 或 `null`）、`throw`（`left`、`right`、`outcome` 或 `null`）、`revealable`。
4. `HTTP-REQ-004` THE 狀態 JSON SHALL NOT 包含籤詩內容；籤詩由 fortune-reveal 提供。

### Requirement 2：不採信前端

#### Acceptance Criteria

1. `HTTP-REQ-005` FOR ANY 前端送來的欄位、查詢參數或標頭（例如 `stick`、`outcome`、`seed`、`left`、`right`、`phase`、`draws`）, THE 回應與存下的狀態 SHALL 與沒有送這些資料時完全相同。
2. `HTTP-REQ-006` THE 控制器 SHALL NOT 讀取 request 的輸入值。

### Requirement 3：錯誤與保護

#### Acceptance Criteria

1. `HTTP-REQ-007` IF 動作在目前階段不允許, THEN THE 系統 SHALL 回 409，JSON 含 `error` 與目前狀態，狀態不變。
2. `HTTP-REQ-008` THE POST 端點 SHALL 經過 CSRF 檢查；沒有有效 token 的請求 SHALL 被拒。
3. `HTTP-REQ-009` WHEN 同一個 IP 在一分鐘內超過 30 次請求, THE 系統 SHALL 回 429。
4. `HTTP-REQ-010` THE 每個路由 SHALL 有名稱（`ritual.show`、`ritual.start`、`ritual.draw`、`ritual.throw`、`ritual.leave`）。
