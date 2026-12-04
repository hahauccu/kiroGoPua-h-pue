# Requirements Document：ritual-ui-flow

> AI-DLC intent：`aidlc/spaces/default/intents/261204-ritual-ui-flow/`（正本：`inception/requirements-analysis/requirements.md`，與本檔內容相同）
> 依據：product.md「流程」、ritual-rules、D-07、D-20；使用者指示「先不管測試了快點做完上線 最後１小時」（D-28：本 spec 以手動瀏覽器確認為主）

## Introduction

把首頁串成完整的儀式：開始 → 默想 → 搖籤 → 擲筊 → 聖筊取籤詩 → 看籤詩與解籤 → 選填姓名產生連結。畫面只送出動作、播放伺服器回傳的結果。

## Requirements

### Requirement 1：流程

#### Acceptance Criteria

1. `FLOW-REQ-001` WHEN 使用者按「開始」, THE 畫面 SHALL 呼叫 `POST /ritual/start` 並顯示默想提示與 60 秒倒數；WHEN 倒數結束或按「想好了」, THE 畫面 SHALL 呼叫 `POST /ritual/draw` 並把回傳的 `stick` 交給搖籤動畫。
2. `FLOW-REQ-002` WHEN 籤落地後使用者點擊擲筊, THE 畫面 SHALL 呼叫 `POST /ritual/throw` 並把回傳的 `throw` 交給擲筊動畫，之後顯示對應的結果文案（`ui.outcome.*`）。
3. `FLOW-REQ-003` WHEN 結果為聖筊, THE 畫面 SHALL 提供「去拿籤詩」，呼叫 `GET /ritual/fortune`，播放籤詩櫃動畫，再顯示籤詩、等級、判斷、解籤與「看英文翻譯」切換。
4. `FLOW-REQ-004` WHEN 結果為笑筊或陰筊, THE 畫面 SHALL 依伺服器的 `draws_left` 提供「重抽」與「離開」；WHEN 階段為 `exhausted`, THE 畫面 SHALL 只顯示「今日緣分未到」與「重試」，按下後呼叫 `POST /ritual/leave` 回首頁。
5. `FLOW-REQ-005` WHEN 結果為立筊, THE 畫面 SHALL 顯示「神明顯靈」並提供「再擲一次」，不改變抽籤次數的顯示（次數一律取自伺服器）。
6. `FLOW-REQ-006` WHEN 使用者在籤詩畫面送出姓名（可空白）, THE 畫面 SHALL 呼叫 `POST /ritual/share` 並顯示回傳的連結。

### Requirement 2：限制

#### Acceptance Criteria

1. `FLOW-REQ-007` THE 畫面 SHALL NOT 在前端決定籤號、擲筊結果或抽籤次數；只送動作名稱與姓名。
2. `FLOW-REQ-008` IF 瀏覽器不支援 WebGL, THEN THE 流程 SHALL 照常進行，只是略過動畫。
