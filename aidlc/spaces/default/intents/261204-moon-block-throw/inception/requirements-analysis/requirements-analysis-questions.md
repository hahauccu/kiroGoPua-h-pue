# Requirements Analysis：問題

> Intent：`261204-moon-block-throw`（THROW，精簡路線，加速模式 D-26：Kiro 代為決定）

## Q1. [Developer] 單片筊如何對應亂數？

A. 每片呼叫一次 `int(0, 399)`：0–198 平面朝上、199–397 凸面朝上、398–399 立起（建議，199 : 199 : 2 的精確整數比例）
X. Other

[Answer]: A（Kiro 代為決定；依 D-08）

## Q2. [Developer] 規則放在哪裡？

A. `App\Domain\Ritual`：`BlockFace`、`ThrowOutcome` enum，`MoonBlocks` 服務與 `BlockThrow` 值物件；文案留給 i18n spec（建議）
X. Other

[Answer]: A（Kiro 代為決定）

## Q3. [Developer] 機率怎麼驗證？

A. 窮舉 400 × 400 種組合算出精確機率；再以正式引擎擲 100,000 次做卡方檢定（df 3、α 1e-6）（建議）
X. Other

[Answer]: A（Kiro 代為決定）

## Q4. [Product] 左右兩片的順序

A. 保留左右兩片各自的落地狀態，給前端動畫使用；結果只看組合，不看順序（建議）
X. Other

[Answer]: A（Kiro 代為決定）
