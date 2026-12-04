# Requirements Analysis：問題

> Intent：`261204-ritual-session`（RITE，精簡路線，加速模式 D-26：Kiro 代為決定）

## Q1. [Developer] 「3 次」數的是什麼？

A. 數抽籤次數：每抽一支籤算一次，含第一次最多 3 次；立筊時同一支籤再擲，不算新的一次（建議，依 D-06、D-09）
X. Other

[Answer]: A（Kiro 代為決定）

## Q2. [Developer] 狀態存在哪？

A. 純領域物件 `RitualState`（不可變），由 `RitualSession` 存進 Laravel session（伺服器端，`SESSION_DRIVER=database`）；讀出時驗證，資料不合法就重設（建議，依 D-07）
X. Other

[Answer]: A（Kiro 代為決定）

## Q3. [Product] 失敗之後能做什麼？

A. 笑筊、陰筊且還有次數：可以重抽或離開；用完 3 次：只能重新開始（「重試」回首頁）（建議，依 D-06）
X. Other

[Answer]: A（Kiro 代為決定）

## Q4. [Developer] 默想 60 秒

A. 只是前端提示，伺服器不計時（依 D-07）
X. Other

[Answer]: A（依 D-07）
