# Requirements Analysis：問題

> Intent：`261204-poem-mcp-server`（MCP，精簡路線，加速模式 D-26：Kiro 代為決定）
> 依據：intent-backlog #19「自製 MCP：依號碼或干支查籤詩、驗證資料」；product「Runtime 不依賴付費 LLM」；POEM-REQ-003..009、CONT-REQ-012（`NoRuntimeLlmTest`）；`App\Domain\Poems\{PoemCatalog, PoemValidator, Poem}`、`App\Domain\Ritual\Stick`、`App\Http\Resources\PoemResource`、`poems:validate`
> 查過的文件：Laravel Boost MCP `search-docs`（packages `laravel/mcp`）：Creating Servers、Local Servers、Tools、Tool Input Schemas、Validating Tool Arguments、Tool Responses／Structured Responses、Tool Annotations、Testing Servers／Unit Tests、MCP Client；`laravel/framework` 12.x 的 `integer:strict` 規則。並對照 `vendor/laravel/mcp`（v1.3.0）原始碼：`Mcp::local()`、`mcp:start {handle}`、`Server::tool()` 測試輔助（`TestResponse::assertHasErrors`、`assertStructuredContent`）、`Laravel\Mcp\Client::local()`、tool 內丟出的 `ValidationException` 會轉成 tool error 回應。
> 現況：`laravel/mcp` v1.3.0 只是 `laravel/boost`（require-dev）的間接相依，`composer.json` 沒有直接要求；`.kiro/settings/mcp.json` 只有 `laravel-boost`。

## Q1. [Developer] 用什麼做 MCP server

A. 用 `laravel/mcp`，改成 `composer require --dev laravel/mcp:^1.3` 直接列在 require-dev（Boost 已經帶進 v1.3.0，不新增實際套件；只在開發時存在，正式環境 `composer install --no-dev` 不會載入）（建議）
B. 用 `laravel/mcp`，列在 require（正式環境也安裝）
C. 不用套件，自己寫 stdio JSON-RPC
D. 另外用 Node 的 MCP SDK 寫，再呼叫 PHP 讀資料
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q2. [Developer] 傳輸方式與對外暴露

A. 只用 `Mcp::local('oracle-poems', PoemServer::class)` 註冊 stdio server（`php artisan mcp:start oracle-poems`），寫在 `routes/ai.php`；不註冊任何 `Mcp::web` 路由，網站上沒有 MCP 端點（建議，開發時給 Kiro 用）
B. 同時提供 web server（例如 `/mcp/poems`）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q3. [Product] 提供哪些功能

A. 四個只讀 tool：`get-poem-by-number`（1–60）、`get-poem-by-ganzhi`（如「甲子」）、`validate-poems`（狀態數量、未審稿數量、格式錯誤）、`list-unreviewed-poems`（`reviewed` 不是 true 的籤號）。不提供寫入工具，審稿由人做（建議）
B. A 再加寫入工具（例如把某首標記為已審稿）
C. A 再加 MCP resource（`poems://liushi-jiazi/{number}`）與 prompt
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q4. [Developer] 查詢結果的格式

A. 以 structured content 回傳，欄位與 `GET /ritual/fortune` 用的 `PoemResource` 完全相同（`number`、`ganzhi`、`label`、`lines`、`variants`、`grade`、`verdict`、`translation`、`explanation`、`source`、`reviewed`），再加 `published`；草稿與待補的籤詩也查得到，方便開發時檢查（建議）
B. 直接回傳 JSON 檔裡的原始項目
C. 純文字摘要
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q5. [Developer] 不合法的輸入

A. 籤號用 `integer:strict` 加 1–60（字串 "7"、小數、布林、null、陣列、缺少都不接受）；干支去掉前後空白後必須是本套 60 組之一（例如「甲丑」不是）；套組名稱沿用 `PoemCatalog` 的 `^[a-z0-9-]+$` 且檔案要存在。不合法時回傳 tool error，訊息說明合法的值與例子，不讓例外跑出 server（建議）
B. 寬鬆接受字串數字與國字數字（「七」「第七首」）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q6. [Developer] 驗證工具與 `poems:validate` 的關係

A. 共用 `PoemCatalog::read()` 與 `PoemValidator`：回報 `valid`、pending／draft／published 數量、未審稿數量、錯誤清單；錯誤清單與 `PoemValidator::errors()` 完全相同。檔案有格式錯誤時仍是成功的 tool 結果（`valid: false`），只有讀不到檔案時才是 tool error（建議）
B. 檔案有錯就回 tool error
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q7. [Developer] 怎麼測

A. Pest：用 `laravel/mcp` 的 `PoemServer::tool()` 測試輔助呼叫 tool；1–60 窮舉比對查詢結果與 `PoemResource`；不合法輸入、損壞的籤詩檔、審稿旗標用 `Tests\Support\Property::forAll` 做 property-based test；arch test 擋寫檔；再用 `Laravel\Mcp\Client::local('php', ['artisan', 'mcp:start', 'oracle-poems'])` 真的啟動 stdio process 做一次整合測試（建議）
B. 只用 MCP Inspector 手動測
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q8. [Developer] Kiro 怎麼接上

A. agent 不能寫 `.kiro/settings/`，由使用者手動在 `.kiro/settings/mcp.json` 加 `oracle-poems`（`php artisan mcp:start oracle-poems`），四個只讀 tool 放進 `autoApprove`；README 記錄這段設定（建議）
B. 不放 `autoApprove`，每次呼叫都要使用者確認
X. Other (please specify)

[Answer]: A（Kiro 代為決定）
