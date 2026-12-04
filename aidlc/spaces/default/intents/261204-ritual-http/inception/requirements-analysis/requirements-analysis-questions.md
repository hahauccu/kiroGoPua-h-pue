# Requirements Analysis：問題

> Intent：`261204-ritual-http`（HTTP，精簡路線，加速模式 D-26：Kiro 代為決定）
> Laravel 12 文件：以 Laravel Boost MCP `search-docs` 查詢 rate limiting 與 CSRF（2026-12-04）

## Q1. [Developer] 端點

A. `GET /ritual`、`POST /ritual/start`、`/draw`、`/throw`、`/leave`；POST 不收任何參數，回傳目前狀態的 JSON（建議，依 D-19）
X. Other

[Answer]: A（Kiro 代為決定）

## Q2. [Developer] 不允許的操作

A. 回 409，JSON 含錯誤訊息與目前狀態，讓前端回到正確畫面（建議）
X. Other

[Answer]: A（Kiro 代為決定）

## Q3. [Developer] 頻率限制

A. `throttle:ritual`：每個 IP 每分鐘 30 次（一輪最多約 10 次請求，留有餘裕），超過回 429（建議）
X. Other

[Answer]: A（Kiro 代為決定）

## Q4. [Developer] CSRF

Boost 文件：CSRF 在跑測試時自動停用。

A. 路由放在 `web` 中介層群組（含 `ValidateCsrfToken`）；測試以「不略過測試環境」的中介層子類別直接驗證沒有 token 會被拒（建議）
X. Other

[Answer]: A（Kiro 代為決定）
