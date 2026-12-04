# Requirements Analysis：問題

> Intent：`261204-poem-content`（CONT，精簡路線，加速模式 D-26）

## Q1. [Product] 原詩來源

[Answer]: 使用者提供 `poems-60.json`（60 首、四句七言、含 4 處異文）。Kiro 檢查：60 首格式全部通過，干支與 `Stick::ganzhi()` 一致；第 1、2、11、60 首與其他公開資料核對相符。出處與吉凶等級由使用者稍後提供。

## Q2. [Lead] 翻譯怎麼產生？

[Answer]: 使用者指示「用 hook 呼叫 AI 做翻譯」。由 agent 類 hook（H7 poem-translate）在 agent 存檔翻譯批次檔時觸發，指示 agent 合併這一批、再產生下一批，直到佇列清空。這是開發時的 AI 使用（D-13），runtime 不呼叫 LLM。

## Q3. [Developer] 出處與等級還沒有時，詩文放在哪個狀態？

A. 新增 `draft` 狀態：有原詩、可以有翻譯與解籤；出處與等級可以是空的；使用者看不到（不算已發布）（建議）
X. Other

[Answer]: A（Kiro 代為決定）

## Q4. [Developer] 一批幾首？

A. 10 首一批，共 6 批；每批一個檔案 `resources/poems/translations/liushi-jiazi-NNN-NNN.json`，保留在 repo 作為 AI 產出紀錄（建議）
X. Other

[Answer]: A（Kiro 代為決定）
