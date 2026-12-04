# Requirements Document：share-link

> AI-DLC intent：`aidlc/spaces/default/intents/261204-share-link/`（正本：`inception/requirements-analysis/requirements.md`，與本檔內容相同）
> 依據：D-16、D-18、ritual-rules「永遠不要 2」；Q1–Q4（Kiro 代為決定）
> 測試：`tests/Feature/Share/ShareLinkTest.php`（含 SHARE-REQ-004 的 property-based test）、`tests/Feature/Share/ReadingsMigrationTest.php`

## Introduction

聖筊確認並看完籤詩後，使用者可以選填姓名、產生專屬連結。紀錄存在資料庫；籤號、籤詩套與時間只從伺服器的 session 取得，使用者只能提供姓名。

## Requirements

### Requirement 1：資料表

#### Acceptance Criteria

1. `SHARE-REQ-001` THE `readings` 資料表 SHALL 有 `public_id`（ULID，唯一）、`set`、`stick_number`、`name`（可為空）、`confirmed_at` 與時間戳記，且只用 SQLite 與 MySQL 都支援的欄位型別；`down()` SHALL 刪除資料表。

### Requirement 2：建立連結

#### Acceptance Criteria

1. `SHARE-REQ-002` WHILE 階段為 `confirmed`, WHEN 前端以 POST 請求 `/ritual/share`, THE 系統 SHALL 以 session 中的籤號與確認時間建立紀錄，並回傳 `url` 與 `id`。
2. `SHARE-REQ-003` IF 階段不是 `confirmed`, THEN THE 系統 SHALL 回 409，不建立紀錄。
3. `SHARE-REQ-004` FOR ANY 前端送來的欄位（除了 `name`）, THE 存下的紀錄 SHALL 與沒有送這些欄位時相同。
4. `SHARE-REQ-005` WHEN 同一輪再次請求建立連結, THE 系統 SHALL 回傳同一個連結並更新姓名，不新增紀錄。
5. `SHARE-REQ-006` THE 姓名 SHALL 為選填；前後空白與控制字元會被移除；超過 40 字時 SHALL 回 422。

### Requirement 3：公開頁

#### Acceptance Criteria

1. `SHARE-REQ-007` WHEN 任何人以 GET 請求 `/r/{public_id}`, THE 系統 SHALL 顯示姓名（若有）、抽籤時間、籤號、干支、原詩、等級、判斷、英譯與英文解籤。
2. `SHARE-REQ-008` IF `public_id` 不存在或格式不符, THEN THE 系統 SHALL 回 404。
3. `SHARE-REQ-009` THE 公開頁 SHALL 跳脫姓名，不執行使用者輸入的 HTML 或指令碼。
4. `SHARE-REQ-010` THE 連結 ID SHALL 是 26 字元的 ULID，資料庫的自動遞增 id SHALL NOT 出現在回應或網址中。

### Requirement 4：保護

#### Acceptance Criteria

1. `SHARE-REQ-011` THE `/ritual/share` SHALL 經過 CSRF 檢查並套用 `throttle:ritual`；路由名為 `ritual.share` 與 `readings.show`。
