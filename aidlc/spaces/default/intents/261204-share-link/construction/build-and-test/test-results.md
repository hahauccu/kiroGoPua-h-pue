# Test Results：share-link

整套 259 passed（7,513 assertions）；lint、analyse（Larastan level 6）、`npm run build` 通過。

| 需求 | 測試 | 結果 |
|---|---|---|
| SHARE-REQ-001 | `ReadingsMigrationTest`：SQLite 欄位與 `public_id` 唯一索引、`down()` 後可再 `up()`、不用 enum／raw SQL | 通過 |
| SHARE-REQ-002 | 聖筊後分享：紀錄的籤號與確認時間來自 session，回傳 `/r/{ulid}` 連結 | 通過 |
| SHARE-REQ-003 | idle、默想、已抽籤、失敗等階段都回 409，資料表沒有新紀錄 | 通過 |
| SHARE-REQ-004 | PBT：同一個 seed 跑兩次，一次附上隨機偽造的 `stick_number`、`set`、`confirmed_at`、`public_id` 等欄位，存下的紀錄必須相同 | 通過 |
| SHARE-REQ-005 | 同一輪分享兩次：一筆紀錄、同一個連結、姓名更新 | 通過 |
| SHARE-REQ-006 | 空白姓名存成 null、去除前後空白與控制字元、41 字回 422 | 通過 |
| SHARE-REQ-007 | 公開頁顯示姓名、時間、籤號、干支、原詩、等級、判斷、英譯與解籤 | 通過 |
| SHARE-REQ-008 | 不存在的 ULID、非 ULID 字串、數字 id 都回 404 | 通過 |
| SHARE-REQ-009 | 姓名 `<script>` 被跳脫 | 通過 |
| SHARE-REQ-010 | 連結 ID 為 26 字元 ULID；回應與網址不含自動遞增 id | 通過 |
| SHARE-REQ-011 | 路由在 web 群組（CSRF）、套用 `throttle:ritual`、名稱正確 | 通過 |

## 刻意植入錯誤的檢查

讓 `ShareController` 採用前端送來的 `stick_number`：SHARE-REQ-004 的 PBT 在第 2 組失敗並回報 seed。還原後通過。

## Hook 與 MCP

- migration-reminder（H4）在建立 migration 時觸發，提醒做三項檢查：SQLite 上的欄位與唯一索引、rollback、rollback 後重新 migrate。三項都做了，並寫成 `ReadingsMigrationTest` 固定下來。
- spec-test-skeleton（H3）建立需求時產生 11 個 pending 測試，全部覆蓋後由 H3 刪除 `ShareLinkPendingTest.php`。
- ULID 主鍵與路由模型綁定的寫法以 Laravel Boost MCP `search-docs` 查證（見 audit 的 spec 建立紀錄）。
