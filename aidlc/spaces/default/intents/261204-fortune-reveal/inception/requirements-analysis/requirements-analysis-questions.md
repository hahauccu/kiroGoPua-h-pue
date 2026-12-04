# Requirements Analysis：問題

> Intent：`261204-fortune-reveal`（REVL，精簡路線，加速模式 D-26：Kiro 代為決定）

## Q1. [Developer] 籤詩從哪裡給？

A. `GET /ritual/fortune` 回傳 JSON；中英文內容一次給齊，語言切換由前端（i18n spec）處理（建議，依 D-14、D-19）
X. Other

[Answer]: A（Kiro 代為決定）

## Q2. [Developer] 沒有聖筊時

A. 回 409（沿用 ritual-http 的處理），不含任何籤詩內容（建議）
X. Other

[Answer]: A（Kiro 代為決定）

## Q3. [Product] 未審稿的翻譯要不要顯示？

A. 顯示，但回應帶 `reviewed: false`，前端可以標示「翻譯審稿中」；未發布的籤詩完全不給（建議）
X. Other

[Answer]: A（Kiro 代為決定；使用者可改為只顯示已審稿）

## Q4. [Developer] 快取

A. 回應標 `Cache-Control: no-store`，避免共用快取把某人的籤給別人（建議）
X. Other

[Answer]: A（Kiro 代為決定）
