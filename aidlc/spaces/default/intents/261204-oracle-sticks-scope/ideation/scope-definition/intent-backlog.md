# Intent Backlog

> Intent：`261204-oracle-sticks-scope`，Ideation 1.4 Scope Definition
> 每一列是一個獨立的 AI-DLC intent，也對應一份 Kiro spec：`.kiro/specs/<label>/`。
> 需求 ID 格式 `<代碼>-REQ-<NNN>`。路線依 Q16：3 個走 express，其餘走 classic。
> 每個 intent 開始前都會先問問題，再產生 spec（使用者規則）。

| # | Label | 代碼 | 路線 | 依賴 | 內容 | PBT 與重點 | 展示的 Kiro 功能 |
|---|---|---|---|---|---|---|---|
| 1 | project-bootstrap | BOOT | express | — | Laravel 12、Pest、Pint、Vite、SQLite、Laravel Boost MCP；排除 composer 問題 | — | MCP（Boost） |
| 2 | kiro-automation | KIRO | express | 1 | steering：ritual-rules、laravel-conventions、poem-format（含負面範例）；hooks：存檔跑 Pint + Pest、spec → 測試骨架、migration 提醒、擋 `.gitignore` 排除 `.kiro`、使用日誌 | 使用日誌是心得文數據來源 | Steering（fileMatch）、Hooks |
| 3 | rng-engine | RNG | classic | 1 | 可注入的亂數來源；正式 `Secure`，測試固定 seed | 同 seed 同序列；輸出永遠在範圍內 | Spec PBT |
| 4 | moon-block-throw | THROW | classic | 3 | 單片 199 : 199 : 2、兩片組合判定（聖、笑、陰、立） | 十萬次分布在容許誤差內；任何兩片組合恰好對應一種結果 | Spec PBT |
| 5 | stick-draw | DRAW | classic | 3 | 1–60 均勻抽籤、干支對應、中文數字 | 均勻性；60 組干支一一對應 | Spec PBT |
| 6 | poem-catalog | POEM | classic | 1 | 籤詩資料格式（號碼、干支、等級、四句七言、英譯、中英解籤）、載入、驗證 | 60 首齊全；每首四句、每句七字 | Steering（poem-format） |
| 7 | poem-content | CONT | classic | 6 | 開發時用 AI 產生英譯與中英解籤；人工審稿流程 | 籤詩異動 → hook 自動驗證 | Hooks |
| 8 | ritual-session | RITE | classic | 4、5 | 儀式狀態機：默想 → 抽籤 → 擲筊 → 開籤／重抽／緣分未到；最多 3 次；立筊不計 | 任何操作順序下沒聖筊就不能開籤；抽籤次數 ≤ 3 | Spec PBT |
| 9 | ritual-http | HTTP | classic | 8 | 各步驟 JSON 端點；不採信前端結果；CSRF、頻率限制 | 任何前端送來的結果欄位都被忽略 | — |
| 10 | fortune-reveal | REVL | classic | 6、8 | 籤詩頁、吉凶中英標示、英文展開 | 只有已開籤的 session 拿得到籤詩 | — |
| 11 | share-link | SHARE | classic | 8 | `readings` 資料表、只從伺服器 session 建立、`/r/{ulid}` 公開頁、姓名驗證 | 無法偽造或竄改紀錄 | Hooks（migration 提醒） |
| 12 | i18n | I18N | classic | 9 | 預設英文、繁中切換、語系保存 | 中英翻譯鍵完全一致 | — |
| 13 | scene-foundation | SCENE | classic | 1 | three.js 場景、燈光、鏡頭、載入失敗備案、減少動態效果 | — | — |
| 14 | stick-shake-animation | SHAKE | classic | 13 | 搖籤、籤滑出落地、撿起顯示籤號；籤號由伺服器給定 | — | — |
| 15 | block-toss-animation | TOSS | classic | 13 | 拋高、落地、停在伺服器給定的面 | — | — |
| 16 | slip-cabinet-animation | CAB | classic | 13 | 60 格籤詩櫃、抽屜、籤詩飛出 | — | — |
| 17 | ritual-ui-flow | FLOW | classic | 9、10、11、12、14、15、16 | 各畫面串接後端；動畫播放到伺服器結果 | — | — |
| 18 | deployment | DEPL | express | 17 | `.env.example`、建置指令、正式環境檢查清單、MySQL 測試；不含平台細節 | — | — |
| 19 | poem-mcp-server | MCP | classic | 6 | 自製 MCP：依號碼或干支查籤詩、驗證資料 | — | MCP（自製） |

## 執行順序

1 → 2 → 3 → 4、5 → 6 → 7 → 8 → 9 → 10、11、12 → 13 → 14、15、16 → 17 → 18 → 19

（4、5 可以並行；10、11、12 可以並行；14、15、16 可以並行。）
