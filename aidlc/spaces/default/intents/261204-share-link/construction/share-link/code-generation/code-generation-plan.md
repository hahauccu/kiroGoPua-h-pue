# Code Generation Plan：share-link

## 做法

```
database/migrations/2026_12_04_000000_create_readings_table.php
app/Models/Reading.php                     $fillable 不含 public_id；creating 時產生 ULID；getRouteKeyName = public_id；$hidden id
app/Http/Requests/ShareReadingRequest.php  name：nullable、string、max:40；prepareForValidation 去空白與控制字元
app/Http/Controllers/ShareController.php   store（只讀 name）、show
resources/views/readings/show.blade.php    公開頁（{{ }} 跳脫）
routes/web.php                             POST /ritual/share（ritual.share）、GET /r/{reading}（readings.show，whereUlid）
```

- 同一輪的判斷：session 鍵 `ritual_share` 存 `{round, public_id}`，`round` = 籤號 + 確認時間；不同就建立新紀錄。
- SHARE-REQ-004 的 PBT：同一個 seed 完成一輪，一次附上隨機偽造欄位（`stick_number`、`stick`、`confirmed_at`、`set`、`public_id`、`id`），比對存下的紀錄（除了 `public_id` 與時間戳記）相同。
- migration 建立時，migration-reminder hook（H4）會觸發；依它的指示檢查並在 test-results 記錄。

## 步驟

- [x] 1. migration 與 Reading 模型
  - _Requirements: SHARE-REQ-001, SHARE-REQ-010_
- [x] 2. ShareReadingRequest、ShareController、路由
  - _Requirements: SHARE-REQ-002, SHARE-REQ-003, SHARE-REQ-004, SHARE-REQ-005, SHARE-REQ-006, SHARE-REQ-011_
- [x] 3. 公開頁
  - _Requirements: SHARE-REQ-007, SHARE-REQ-008, SHARE-REQ-009_
- [x] 4. 測試（範例與 PBT）與全部檢查
  - _Requirements: 全部_
