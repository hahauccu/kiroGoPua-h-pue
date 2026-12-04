# Requirements Analysis：問題

> Intent：`261204-poem-catalog`（POEM，精簡路線，加速模式 D-26：Kiro 代為決定）

## Q1. [Developer] 資料格式與位置

A. 每套籤詩一個 JSON 檔：`resources/poems/<set>.json`，60 首放在 `poems` 陣列；之後加新的一套只要加檔案（建議，符合 D-12）
X. Other

[Answer]: A（Kiro 代為決定）

## Q2. [Product] 還沒有原詩的籤怎麼處理？

目前只有第一首原詩經過核對；其餘 59 首的原文來源待使用者決定（見 poem-content）。

A. 59 首先標 `status: "pending"`，只填籤號與干支；驗證指令可以分開回報「格式錯誤」與「尚未完成」（建議，不捏造古詩）
B. 先用 AI 產生暫代詩文
X. Other

[Answer]: A（Kiro 代為決定；B 違反 poem-format「永遠不要改動原詩」與不捏造的原則）

## Q3. [Product] 吉凶對照

使用者要「明確的吉或凶」（Q2）並保留傳統等級（Q21）。

A. 等級 → 判斷：上上、上吉、上、中吉 → 吉（Favorable）；中平、中 → 平（Neutral）；下、下下 → 凶（Unfavorable）（建議；「中平」在傳統上不算吉也不算凶，硬分會失真）
B. 只分吉、凶，中平算吉
X. Other

[Answer]: A（Kiro 代為決定；使用者可改為 B）

## Q4. [Developer] H6 poem-validate hook

A. 本 spec 實作：agent 存檔 `resources/poems/*.json` 時執行驗證（建議，kiro-automation 的 Q4 已約定）
X. Other

[Answer]: A（Kiro 代為決定）
