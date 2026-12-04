# Requirements Analysis：問題

> Intent：`261204-stick-draw`（DRAW，精簡路線，加速模式 D-26：Kiro 代為決定）

## Q1. [Developer] 抽籤方式

A. 每次抽籤呼叫一次 `RandomSource::int(1, 60)`；同一輪重抽可以抽到同一支（真實籤筒抽完會放回）（建議）
B. 同一輪不重複
X. Other

[Answer]: A（Kiro 代為決定）

## Q2. [Developer] 干支與中文數字放哪裡？

A. `App\Domain\Ritual\Stick` 值物件提供籤號、干支、中文數字與「第X首」標籤；干支規則依 rough-mockups 已核對的順序（建議）
X. Other

[Answer]: A（Kiro 代為決定）
