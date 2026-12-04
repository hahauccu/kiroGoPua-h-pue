# Initiative Brief：Oracle Sticks

> Intent：`261204-oracle-sticks-scope`，Ideation 1.7 Approval and Handoff
> 一頁摘要，給接手每個實作 intent 的人（包括之後的 Kiro 對話）。

## 要做什麼

把台灣廟宇的求籤（抽籤 + 擲筊）做成瀏覽器裡的 3D 決策工具，參加 Kiroween 2026。使用者默想問題、搖籤、擲筊，得到聖筊後從籤詩櫃取出籤詩，看清楚的中英解籤，並可產生專屬連結。

## 必守的規則

1. 結果只由伺服器的 CSPRNG 產生；前端只送動作、只播放結果。
2. runtime 不呼叫付費 LLM。
3. `.kiro/` 的任何檔案都不得被 gitignore。
4. repo 公開：不放密鑰、`.env`、部署細節。
5. 每個 intent 先問問題、再寫 spec、spec commit 後才寫程式。
6. Pest 測試，機率與流程規則必須有 property-based test。

## 已鎖定的關鍵數字

| 項目 | 值 |
|---|---|
| 單片筊機率（平面 : 凸面 : 立起） | 199 : 199 : 2 |
| 兩片組合 | 聖筊 49.50%、笑筊 24.75%、陰筊 24.75%、立筊約 1.00% |
| 每輪最多抽籤 | 3 次（含第一次），立筊不計 |
| 籤詩 | 六十甲子籤 60 首，每首四句七言 |
| 默想時間 | 60 秒（前端提示） |

## 交接

- 產品定義：`../intent-capture/intent-statement.md`
- 範圍與風險：`../scope-definition/scope-document.md`
- 待辦與順序：`../scope-definition/intent-backlog.md`
- 決策紀錄：`decision-log.md`
- 原型：`../rough-mockups/prototype.html`（只供預覽）
- 領域研究：`aidlc/spaces/default/knowledge/`

**下一個 intent**：`project-bootstrap`（BOOT，express 路線）。開始前先問問題。
