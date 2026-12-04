---
inclusion: always
---

# 產品：Oracle Sticks

> 同步來源：`aidlc/spaces/default/intents/261204-oracle-sticks-scope/ideation/intent-capture/intent-statement.md`（完整版與決定來源在該檔）。

## 概念

重現台灣廟宇的求籤儀式（抽籤 + 擲筊），把這個有三千年歷史的隨機數產生器改造成決策工具。參加 Kiroween 2026 hackathon；評審免費測試到 2027-01-29。

## 流程

開始 → 默想問題（60 秒或按「想好了」）→ 搖籤、一支籤落地 → 擲筊 → 聖筊：到籤詩櫃取籤詩 → 看籤詩與解籤 → 選填姓名產生專屬連結。

- 擲筊一次，聖筊就成功；笑筊、陰筊算失敗，可以重抽或離開；立筊顯示「神明顯靈」並再擲一次，不計次數。
- 包含第一次最多抽 3 次；用完顯示「今日緣分未到，建議明天再來」，只有「重試」回首頁。

## 內容與語言

- 六十甲子籤 60 首，之後可加其他套。傳統吉凶等級並附英文。
- 英譯與中英解籤在開發時用 AI 產生、人工審稿，存成靜態資料。
- 預設英文，可切換繁中。中文原詩旁有按鈕展開英文翻譯與解釋。
- 擲筊結果文案：The gods say OK.（聖筊）／The gods laugh.（笑筊）／The gods say no.（陰筊）／The gods are here.（立筊）

## 不做

帳號、抽籤前的擲筊請示、三聖筊、可驗證公平。

## Intent 待辦

> 同步來源：`aidlc/spaces/default/intents/261204-oracle-sticks-scope/ideation/scope-definition/intent-backlog.md`（依賴、PBT 重點、Kiro 功能在該檔）。
> 每個 intent 對應 `.kiro/specs/<label>/`；開始前先問問題，再產生 spec。

| # | Spec | 代碼 | 路線 | 里程碑 |
|---|---|---|---|---|
| 1 | project-bootstrap | BOOT | express | M1 |
| 2 | kiro-automation | KIRO | express | M1 |
| 3 | rng-engine | RNG | classic | M2 |
| 4 | moon-block-throw | THROW | classic | M2 |
| 5 | stick-draw | DRAW | classic | M2 |
| 6 | poem-catalog | POEM | classic | M3 |
| 7 | poem-content | CONT | classic | M3 |
| 8 | ritual-session | RITE | classic | M4 |
| 9 | ritual-http | HTTP | classic | M4 |
| 10 | fortune-reveal | REVL | classic | M4 |
| 11 | share-link | SHARE | classic | M4 |
| 12 | i18n | I18N | classic | M4 |
| 13 | scene-foundation | SCENE | classic | M5 |
| 14 | stick-shake-animation | SHAKE | classic | M5 |
| 15 | block-toss-animation | TOSS | classic | M5 |
| 16 | slip-cabinet-animation | CAB | classic | M5 |
| 17 | ritual-ui-flow | FLOW | classic | M5 |
| 18 | deployment | DEPL | express | M6 |
| 19 | poem-mcp-server | MCP | classic | M6（有時間才做） |

M1–M4 是可交件的最小範圍。
