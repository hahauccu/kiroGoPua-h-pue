# Requirements Analysis：問題

> Intent：`261204-share-link`（SHARE，精簡路線，加速模式 D-26：Kiro 代為決定）
> Laravel 12 文件：ULID 欄位、路由模型綁定自訂鍵以 Boost MCP `search-docs` 查詢（2026-12-04）

## Q1. [Developer] 連結 ID

A. `readings.public_id`：ULID（26 字元、80 位元隨機），連結 `/r/{public_id}`；資料庫自動遞增 id 不對外（建議，依 D-16「無法猜測」）
X. Other

[Answer]: A（Kiro 代為決定）

## Q2. [Product] 同一輪按兩次「產生連結」

A. 同一輪只建立一筆紀錄；再按一次回傳同一個連結並更新姓名（建議，避免洗出大量紀錄）
X. Other

[Answer]: A（Kiro 代為決定）

## Q3. [Developer] 姓名

A. 選填；去掉前後空白與控制字元，最多 40 字；顯示時一律跳脫（建議）
X. Other

[Answer]: A（Kiro 代為決定）

## Q4. [Product] 公開頁顯示什麼

A. 姓名（若有）、抽籤時間（UTC，前端再轉當地時間）、籤號與干支、原詩、等級與判斷、英譯與解籤；英文為主（i18n spec 再加切換）（建議）
X. Other

[Answer]: A（Kiro 代為決定）
