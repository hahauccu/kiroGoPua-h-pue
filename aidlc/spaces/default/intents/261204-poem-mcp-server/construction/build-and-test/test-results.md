# Test Results：poem-mcp-server

`./vendor/bin/pest tests/Feature/Mcp`：23 passed（2,978 assertions，3.12 秒）。`./vendor/bin/pint routes/ai.php app/Mcp tests/Feature/Mcp` 通過；`composer analyse`（Larastan level 6）No errors。整套 `composer test` 與 `composer lint` 由主 agent 在整合時執行（平行工作規則）。

## 需求對照

測試都在 `tests/Feature/Mcp/PoemMcpServerTest.php`。

| 需求 | 測試 | 結果 |
|---|---|---|
| MCP-REQ-001 | 以 Symfony Process 真的啟動 `php artisan mcp:start oracle-poems`，stdin 寫入 `initialize`、`notifications/initialized`、`tools/list`、兩次 `tools/call` 後關閉；process 結束碼 0，`serverInfo.name` 為 Oracle Sticks Poems，列出四個 tool 且都是 `readOnlyHint: true`、`openWorldHint: false`；第 1 首回「甲子」與「日出便見風雲散」，「乙丑」回第 7 首 | 通過 |
| MCP-REQ-001 | 同一程序內 `PoemServer::tools()`：四個 tool 類別都已註冊，annotations 為 read-only、idempotent、closed-world | 通過 |
| MCP-REQ-002 | `Registrar::servers()` 只有 `oracle-poems`（local）；路由表沒有 `Laravel\Mcp` 的 action 或含 `mcp` 的 URI；`routes/ai.php` 沒有 `Mcp::web`、`oauthRoutes`；`composer.json` 的 `laravel/mcp` 只在 `require-dev` | 通過 |
| MCP-REQ-003 | README「開發用 MCP server」一節含 `.kiro/settings/mcp.json` 與 `php artisan mcp:start oracle-poems`；解析其中的 JSON 片段：`command` 為 php、`args` 為 `artisan mcp:start oracle-poems`、`autoApprove` 為四個 tool | 通過 |
| MCP-REQ-004 | 1–60 窮舉：structured content 與 `PoemResource` 對 `PoemCatalog::poem()` 的結果加上 `published` 完全相同 | 通過 |
| MCP-REQ-004 | 暫存籤詩檔裡把第 5 首改成 pending、第 9 首改成 draft：兩首都查得到、`published` 為 false、與 `PoemResource` 相同；同一個 `PoemCatalog` 實例下修改檔案後，下一次呼叫就看到新內容 | 通過 |
| MCP-REQ-005 | 1–60 窮舉＋PBT 200 組（干支前後隨機加 0–3 個空白、tab、`\n`、`\r`、`\x0B`）：依干支查詢與依籤號查詢結果完全相同 | 通過 |
| MCP-REQ-006 | PBT 300 組（缺少、數字字串、前置空白的數字字串、文字、小數、布林、null、陣列、0、61 以上、負數、接近 `PHP_INT_MAX`；四分之一附 `set`）：一律是 tool error（`result.isError`，不是 JSON-RPC error），訊息含「number must be an integer from 1 to 60.」，沒有 structured content 與詩文 | 通過 |
| MCP-REQ-007 | PBT 300 組（缺少、非字串、0–4 個隨機漢字、天干配錯陰陽的地支、顛倒、多一字、ASCII、全形空白開頭；排除剛好合法的值）：一律是 tool error，訊息含「甲子 (No. 1)」與「乙丑 (No. 7)」；另外逐一確認需求列的「甲丑」、「子甲」、「甲」、「甲子子」 | 通過 |
| MCP-REQ-008 | 沒給 `set` 用 liushi-jiazi，`set: null` 同預設，給 `test-set` 就讀 `test-set.json`（四個 tool 都確認） | 通過 |
| MCP-REQ-008 | 8 組不合法或不存在的 `set`（`../../.env`、大寫、空白、`.json`、空字串、`guanyin-100`、整數、陣列）× 四個 tool：都是 tool error | 通過 |
| MCP-REQ-008 | 籤詩檔驗證失敗時，兩個查詢 tool 回 tool error，訊息含前幾個錯誤（「poem 3: ganzhi must be 甲辰」、「poem 4: line 1」）與 validate-poems；`validate-poems` 則以資料回報 `valid: false`；JSON 壞掉時四個 tool 都是 tool error | 通過 |
| MCP-REQ-009 | PBT 200 組：從真實檔案出發隨機套用 1–4 個破壞（籤號、干支、狀態、刪詩句、詩句改成 6 字、譯文 3 行、`reviewed` 非布林、英文加 "God"、刪一首）；`errors` 與 `PoemValidator::errors()` 完全相同（含順序），`valid`、三種狀態數量與未審稿數量與手算相同 | 通過 |
| MCP-REQ-010 | PBT 200 組：每首的 `reviewed` 隨機為 true、false、`'true'`、1、null 或缺少，一半的組再打亂順序；列表與「依籤號遞增、`reviewed !== true`」的期望完全相同 | 通過 |
| MCP-REQ-011 | PBT 100 組：每組 1–10 次隨機 tool 呼叫（含不合法籤號、干支、`set`，例如 `../../.env`、`imports`、`translations`），每組結束後 `resources/poems/` 下所有檔案的 sha256 與開始前相同 | 通過 |
| MCP-REQ-011 | arch test：`App\Mcp` 不使用 `PoemFile`、`file_put_contents`、`fopen`、`fwrite`、`unlink`、`rename`、`copy`、`touch`、`mkdir`、`rmdir`、`DB`、`File`、`Storage`、`Http` facade、`Illuminate\Database`、`Illuminate\Http\Client` | 通過 |

## 刻意植入錯誤的檢查

每次只改一處，跑 `./vendor/bin/pest tests/Feature/Mcp`，再用備份 `cp` 還原並以 `cmp` 確認與備份相同。

| 植入的錯誤 | 結果 |
|---|---|
| `GetPoemByNumber` 的 `integer:strict` 改成 `integer`（接受數字字串） | MCP-REQ-006 PBT 第 1 組失敗（seed 1157550767795844504，輸入 `' 38'`）；1 failed、22 passed。已還原 |
| `GetPoemByNumber` 在驗證前對非整數 `number` 丟 `RuntimeException` | MCP-REQ-006 PBT 第 3 組失敗（seed 6252880847075957881，輸入 `number: null`；tool error 變成 "An internal server error occurred."，不含籤號說明）；1 failed。已還原 |
| `GetPoemByGanzhi` 的干支對照表差一（`$n % 60 + 1`） | 3 failed：MCP-REQ-001 stdio 測試（「乙丑」回第 8 首）、MCP-REQ-005（60 首窮舉）、MCP-REQ-008（test-set 的「甲子」）。已還原 |
| `GetPoemByGanzhi` 拿掉 `trim()` | MCP-REQ-005 PBT 第 1 組失敗（seed 3462183085689188651）；窮舉部分仍通過。已還原 |
| `ValidatePoems` 少回最後一條錯誤（`array_slice($errors, 0, -1)`） | MCP-REQ-009 PBT 第 1 組失敗（seed 879925410927612167）；1 failed。已還原 |

還原後再跑一次：23 passed（2,978 assertions）。

第一次嘗試時，備份指令與植入錯誤的編輯同時送出，備份拿到的是已改壞的檔案（那一輪 5 failed，三處錯誤同時存在）。三處改動都是我寫的單行，已逐字改回原樣，重新備份後再一次只植入一處，上表是重做後的結果。

## 本機實際執行 `php artisan mcp:start oracle-poems`

把 8 行 JSON-RPC（`initialize`、`notifications/initialized`、`tools/list`、5 次 `tools/call`）從 stdin 送進 `php artisan mcp:start oracle-poems`，結束碼 0：

- `initialize`：serverInfo `Oracle Sticks Poems` 1.0.0，protocolVersion `2025-06-18`。
- `tools/list`：`get-poem-by-number`、`get-poem-by-ganzhi`、`validate-poems`、`list-unreviewed-poems`，四個都是 `readOnlyHint: true`、`idempotentHint: true`、`openWorldHint: false`。
- `get-poem-by-number {number: 1}`：第一首，甲子，「日出便見風雲散」，大吉 / Great Fortune。
- `get-poem-by-number {number: "1"}`：tool error「number must be an integer from 1 to 60.」
- `get-poem-by-ganzhi {ganzhi: " 乙丑 "}`：第七首。
- `validate-poems {}`：`valid: true`、pending 0、draft 0、published 60、unreviewed 60、errors 空。
- `list-unreviewed-poems {set: "../x"}`：tool error「Invalid poem set name ../x. …」

目前 60 首都是 published，但 `reviewed` 全部是 false（unreviewed 60），審稿進度可以用 `list-unreviewed-poems` 追。

## Hook 與 MCP

- 這是本專案自製的 MCP server（`laravel/mcp` v1.3.0，`Mcp::local`，stdio），不是外部服務。只在開發時使用：`laravel/mcp` 在 `require-dev`，正式環境 `composer install --no-dev` 不會載入 `routes/ai.php`。
- 實作時用 Laravel Boost MCP 的 `search-docs` 查了 laravel/mcp 的 tool annotations、structured response、參數驗證與 `Client::local`；細節以 `vendor/laravel/mcp`（v1.3.0）原始碼為準（`ToolInvoker` 把例外轉成 tool error、`TestResponse`、`StdioTransport` 在 stdin EOF 結束）。
- Kiro 還沒有透過 MCP 設定實際呼叫這四個 tool：agent 不能寫 `.kiro/settings/`，需要使用者把下面這段加進 `.kiro/settings/mcp.json` 的 `mcpServers`，之後再由 Kiro 呼叫四個 tool 各一次並補記於此：

```json
"oracle-poems": {
  "command": "php",
  "args": ["artisan", "mcp:start", "oracle-poems"],
  "disabled": false,
  "autoApprove": ["get-poem-by-number", "get-poem-by-ganzhi", "validate-poems", "list-unreviewed-poems"]
}
```

- spec-test-skeleton hook 在建立需求時產生 `tests/Feature/Pending/PoemMcpServerPendingTest.php`。現在每個 ID 都有完整 ID 開頭的測試；pending 檔由 hook 在下次觸發時刪除，我沒有手動改它。

## 主 agent 整合後

整套（SQLite）383 passed（747,983 assertions），`composer lint`、`composer analyse`、`npm run build` 通過。tasks 第 5 步待使用者把 `oracle-poems` 加進 `.kiro/settings/mcp.json`（agent 不能寫該目錄），之後由 Kiro 實際呼叫四個 tool 並補記於此。
