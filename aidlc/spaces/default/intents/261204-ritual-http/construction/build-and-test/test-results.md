# Test Results：ritual-http

整套 230 passed（7,031 assertions）；lint、analyse 通過。

| 需求 | 測試 | 結果 |
|---|---|---|
| HTTP-REQ-001、003 | idle 狀態的完整 JSON | 通過 |
| HTTP-REQ-002、003 | 一整輪：開始 → 抽 27 → 笑筊 → 抽 5 → 聖筊 → 離開；session 保存 | 通過 |
| HTTP-REQ-004 | 回應不含籤詩內容 | 通過 |
| HTTP-REQ-005 | PBT 60 組：同一 seed 跑兩次，一次附隨機偽造的 body、query、header，每一步回應與 session 完全相同 | 通過 |
| HTTP-REQ-006 | 原始碼掃描 + Pest arch test | 通過 |
| HTTP-REQ-007 | 不允許的操作回 409 並附目前狀態 | 通過 |
| HTTP-REQ-008 | 路由屬於 `web` 群組且含 `ValidateCsrfToken`；直接執行中介層：沒有 token 丟 `TokenMismatchException`，有 token 通過 | 通過 |
| HTTP-REQ-009 | 同一 IP 第 31 次回 429，換 IP 仍可用 | 通過 |
| HTTP-REQ-010 | 5 個路由名稱與方法 | 通過 |

## 刻意植入錯誤的檢查

讓 `draw` 在請求帶 `stick` 時採用它（違反 ritual-rules 永遠不要 2）：HTTP-REQ-005 的 PBT 在第 1 組失敗並回報 seed。還原後通過。

## Laravel 文件

rate limiting（`RateLimiter::for`、`Limit::perMinute()->by()`、`throttle:<name>`）與「測試時 CSRF 自動停用」都以 Laravel Boost MCP 的 `search-docs` 查詢 laravel/framework 12.x 文件後實作。

## 測試中發現的問題

- 期望值寫錯：第 27 首的干支是戊辰（`Stick` 正確，測試錯）。
- Laravel 的路由會快取控制器實例；PBT 兩次執行之間需要 `flushController()`，否則第二次會沿用第一次的亂數來源。正式環境每個請求是新的程序，不受影響。
- `RateLimiter::clear('ritual')` 清不到以 IP 為鍵的計數；改為清空測試用的 cache。
