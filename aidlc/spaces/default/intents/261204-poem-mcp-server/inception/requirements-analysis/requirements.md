# Requirements Document：poem-mcp-server

> AI-DLC intent：`aidlc/spaces/default/intents/261204-poem-mcp-server/`（正本：`inception/requirements-analysis/requirements.md`，與本檔內容相同）
> 依據：intent-backlog #19、product「Runtime 不依賴付費 LLM」、POEM-REQ-003..009、CONT-REQ-012；Q1–Q8（Kiro 代為決定）
> 測試：`tests/Feature/Mcp/PoemMcpServerTest.php`（含 MCP-REQ-005、MCP-REQ-006、MCP-REQ-007、MCP-REQ-009、MCP-REQ-010、MCP-REQ-011 的 property-based test）

## Introduction

用 `laravel/mcp` 做一個只在開發時使用的本機 MCP server（`oracle-poems`），讓 Kiro 依籤號或干支查籤詩，並檢查籤詩檔的格式與審稿進度。所有 tool 只讀，結果全部來自 `PoemCatalog` 與 `PoemValidator`，和網站顯示的內容一致。網站上沒有 MCP 端點，server 也不呼叫任何 LLM。

## Requirements

### Requirement 1：本機 server

#### Acceptance Criteria

1. `MCP-REQ-001` WHEN Kiro 以 `php artisan mcp:start oracle-poems` 啟動 server, THE server SHALL 以 stdio 回應 MCP 的 `initialize` 與 `tools/list`，列出 `get-poem-by-number`、`get-poem-by-ganzhi`、`validate-poems`、`list-unreviewed-poems` 四個 tool，每個都標記為只讀（`readOnlyHint: true`）且不接觸外部系統（`openWorldHint: false`）。
2. `MCP-REQ-002` THE 應用 SHALL 只用 `Mcp::local()` 註冊 `oracle-poems`，不註冊任何 `Mcp::web()` 路由，網站的路由表 SHALL 沒有 MCP 端點；`laravel/mcp` SHALL 只列在 `composer.json` 的 `require-dev`。
3. `MCP-REQ-003` THE README SHALL 記錄使用者要加進 `.kiro/settings/mcp.json` 的 `oracle-poems` 設定（指令 `php artisan mcp:start oracle-poems`，四個 tool 放在 `autoApprove`）。

### Requirement 2：查詢籤詩

#### Acceptance Criteria

1. `MCP-REQ-004` WHEN `get-poem-by-number` 收到 1–60 的整數 `number`, THE tool SHALL 回傳 structured content，欄位與值和 `App\Http\Resources\PoemResource` 對同一首 `PoemCatalog::poem()` 的結果完全相同，再加上 `published`（布林）；草稿與待補的籤詩 SHALL 也能查到。
2. `MCP-REQ-005` FOR ANY 籤號 1–60, `get-poem-by-ganzhi` 以 `App\Domain\Ritual\Stick::ganzhi()` 的干支查到的結果 SHALL 與 `get-poem-by-number` 以該籤號查到的完全相同；干支前後的空白 SHALL 被忽略。
3. `MCP-REQ-006` IF `get-poem-by-number` 的 `number` 缺少、不是整數（包含數字字串、小數、布林、null、陣列）、或不在 1–60, THEN THE tool SHALL 回傳 tool error，訊息說明籤號必須是 1–60 的整數；THE server SHALL 不讓例外離開 tool，也不回傳任何籤詩內容。
4. `MCP-REQ-007` IF `get-poem-by-ganzhi` 的 `ganzhi` 缺少、不是字串、或去掉前後空白後不是本套 60 組干支之一（例如「甲丑」、「子甲」、「甲」、「甲子子」）, THEN THE tool SHALL 回傳 tool error，訊息附上合法的例子（「甲子」為第 1 首、「乙丑」為第 7 首）；THE server SHALL 不讓例外離開 tool。

### Requirement 3：套組與檔案狀態

#### Acceptance Criteria

1. `MCP-REQ-008` WHERE tool 收到選填的 `set`, THE tool SHALL 使用該套組，沒給時 SHALL 使用 `liushi-jiazi`；IF `set` 不符合 `^[a-z0-9-]+$` 或檔案不存在, THEN THE tool SHALL 回傳 tool error；IF 查詢用的籤詩檔無法通過 `PoemValidator`, THEN 兩個查詢 tool SHALL 回傳 tool error，訊息列出前幾個錯誤並建議改用 `validate-poems`。

### Requirement 4：驗證與審稿進度

#### Acceptance Criteria

1. `MCP-REQ-009` FOR ANY 籤詩檔內容（包含被改壞的：籤號、干支、狀態、詩句、譯文、`reviewed` 錯誤，或寫成 "God"）, `validate-poems` SHALL 回傳 `valid`、`pending`／`draft`／`published` 的數量、未審稿數量與 `errors`；`errors` SHALL 與 `PoemValidator::errors()` 對同一份內容的結果完全相同（順序也相同），`valid` SHALL 等於 `errors` 為空；格式錯誤 SHALL 不算 tool error。
2. `MCP-REQ-010` FOR ANY 籤詩檔的 `reviewed` 旗標組合, `list-unreviewed-poems` SHALL 依籤號遞增列出 `reviewed` 不是 `true` 的每一首（`number`、`ganzhi`、`status`），不多也不少。

### Requirement 5：只讀

#### Acceptance Criteria

1. `MCP-REQ-011` FOR ANY 四個 tool 的呼叫序列與參數（包含不合法的）, `resources/poems/` 下的所有檔案 SHALL 在呼叫前後內容完全相同；`App\Mcp` 的程式 SHALL 不使用 `App\Domain\Poems\PoemFile`、檔案寫入函式、資料庫或 HTTP client。
