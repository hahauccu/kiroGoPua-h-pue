# Scope Document：Oracle Sticks

> Intent：`261204-oracle-sticks-scope`，Ideation 1.4 Scope Definition
> 產品定義見 `../intent-capture/intent-statement.md`；本檔只定範圍邊界、里程碑與風險。

## 範圍內

| 區塊 | 內容 |
|---|---|
| 儀式 | 默想 → 抽籤 → 擲筊 → 取籤詩 → 解籤；最多 3 次；立筊再擲不計次數 |
| 規則引擎 | 伺服器端 CSPRNG、擲筊機率 199 : 199 : 2、1–60 均勻抽籤、干支對應 |
| 內容 | 六十甲子籤 60 首：原詩、干支、吉凶等級、英譯、中英解籤 |
| 分享 | 選填姓名、專屬連結、資料庫保存、公開檢視頁 |
| 介面 | 3D 場景（搖籤、擲筊、籤詩櫃）、預設英文、繁中切換 |
| Kiro | steering、hooks、Laravel Boost MCP、自製籤詩 MCP、spec 內 PBT |
| 部署準備 | `.env.example`、建置指令、正式環境檢查清單（與平台無關） |

## 範圍外

- 帳號、登入、個人歷史紀錄
- 抽籤前的擲筊請示、三聖筊
- 可驗證公平（commit-reveal）
- 六十甲子籤以外的籤詩
- 任何部署平台的設定檔、主機資訊、密鑰（使用者自行在機器上處理）
- runtime 呼叫任何付費 LLM

## 里程碑

| 里程碑 | 包含的 intent | 完成時可以展示 |
|---|---|---|
| M1 基礎 | 1 project-bootstrap、2 kiro-automation | Laravel 專案跑得起來；hooks 真的會觸發 |
| M2 規則引擎 | 3 rng-engine、4 moon-block-throw、5 stick-draw | 公平性與不變量的 PBT 全部通過 |
| M3 內容 | 6 poem-catalog、7 poem-content | 60 首完整、驗證通過、審稿完成 |
| M4 後端流程 | 8 ritual-session、9 ritual-http、10 fortune-reveal、11 share-link、12 i18n | 不用 3D 也能用 API 完成整個儀式並產生連結 |
| M5 3D 前端 | 13 scene-foundation、14 stick-shake-animation、15 block-toss-animation、16 slip-cabinet-animation、17 ritual-ui-flow | 原型的體驗接上真的後端 |
| M6 收尾 | 18 deployment、19 poem-mcp-server | 正式環境可測；自製 MCP 可用 |

M1–M4 是能交件的最小範圍；M5 決定體驗分數；19 poem-mcp-server 有時間才做。

## 風險

| 風險 | 影響 | 對策 |
|---|---|---|
| 本機 `composer --version` 沒有回應 | 無法建立 Laravel 專案 | project-bootstrap 第一步先排除 |
| Kiro 內建 PBT 不確定支援 PHP / Pest | PBT 要自己寫 | rng-engine 時先試；不行改用 Pest + 自寫 generator（Q11） |
| AI 產生的英譯、解籤不正確或冒犯 | 文化與內容品質 | 人工審稿後才進資料；hook 驗證格式 |
| 現代白話解籤可能有著作權 | 法律風險 | 只用公有領域的古詩原文；解籤自行產生，不轉載 |
| 本機 SQLite 與正式環境 MySQL 的 SQL 差異 | 正式環境才出錯 | 只用 Eloquent / Query Builder 的可攜寫法；deployment 前在 MySQL 跑一次測試 |
| three.js 在手機上效能不足 | 體驗差 | scene-foundation 設定像素比上限、減少動態效果的設定、載入失敗備案 |
| 提交截止日未知 | 排程無法倒推 | 依里程碑順序做，M4 完成即可交件 |
| repo 公開 | 洩漏密鑰或部署資訊 | steering「公開 repo」規則；kiro-automation 可加入擋下 `.env` 的 hook |
