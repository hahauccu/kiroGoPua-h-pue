# Design Document：share-link

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-share-link/construction/share-link/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/share-link/requirements.md`

## Overview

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
