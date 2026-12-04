# Kiroween 評分：Kiro 使用深度

> 來源：使用者提供（2026-12-04 對話）。去年贏家的數字為使用者轉述，未另行查證。

Kiro 使用深度屬於五項評分中的 **Technological Implementation（佔 20%）**。評審看 `.kiro/` 目錄與心得文。

| 項目 | 評審重點 | 去年贏家量級 | 本專案目標 |
|---|---|---|---|
| Specs | 數量；EARS；requirements → design → tasks 三件齊全；tasks 有打勾紀錄；真的照規格走，不是事後補文件 | Blood Stream 25 個、Faxi 16+ | 使用者規劃 10 個，可把大 spec 拆細 |
| Steering | 2–3 份；專案規則加負面範例（「永遠不要…」）；量化效果寫進心得文 | Blood Stream 宣稱錯誤率 30% → 5% | ritual-rules、laravel-conventions、poem-format |
| Hooks | 3–4 個，要真的在跑，能展示「觸發 → 自動做了什麼」；裝飾性 hook 沒分 | — | spec → 測試骨架、籤詩異動 → 驗證 + 解籤翻譯、migration → 提醒、使用日誌 |
| MCP | 用真的 server；有自製 MCP 更佳 | Faxi 自製 MCP 加分 | Laravel Boost；籤詩 MCP（Spec 10，有時間再做） |
| PBT | 從 spec 生成的不變量測試 | — | 公平性（擲筊分布）、「沒有聖筊就不開籤」 |

## 推論出的工作規則

- spec 必須在程式之前 commit，git 歷史才能證明「照規格走」。
- 心得文中的量化數字必須來自實際紀錄（例如 hook 產生的日誌），不可估計或引用他人數字充當自己的成果。
