# Code Generation Plan：poem-mcp-server

## 做法

```
composer.json                              require-dev 加 "laravel/mcp": "^1.3"（主 agent 執行 composer require --dev；lock 已是 v1.3.0）
routes/ai.php                              Mcp::local('oracle-poems', PoemServer::class)；只有 local，沒有 web
app/Mcp/Servers/PoemServer.php             #[Name('Oracle Sticks Poems')]、#[Version]、#[Instructions]；$tools 四個
app/Mcp/Tools/GetPoemByNumber.php          name get-poem-by-number；number（integer:strict, between:1,60）、set（選填）
app/Mcp/Tools/GetPoemByGanzhi.php          name get-poem-by-ganzhi；ganzhi（string，trim 後比對 1–60 的 Stick::ganzhi()）、set
app/Mcp/Tools/ValidatePoems.php            name validate-poems；set；PoemCatalog::read() + PoemValidator::errors()
app/Mcp/Tools/ListUnreviewedPoems.php      name list-unreviewed-poems；set；reviewed !== true 的 number、ganzhi、status
app/Mcp/Support/PoemPayload.php            Poem → PoemResource::resolve() + published；set 名稱檢查與「檔案無效」錯誤訊息
tests/Feature/Mcp/PoemMcpServerTest.php    範例、PBT、arch、stdio 整合測試
README.md                                  「開發用 MCP server」一節：mcp.json 片段（主 agent 或經同意後修改）
```

- 四個 tool 都加 `#[IsReadOnly]`、`#[IsIdempotent]`、`#[IsOpenWorld(false)]`，用 `#[Description]` 寫清楚用途；以 `protected string $name` 固定 tool 名稱。
- 輸入驗證用 `$request->validate()`，自訂訊息：籤號「number must be an integer from 1 to 60」；干支「ganzhi must be one of the 60 stem-branch pairs of this set, e.g. 甲子 (No. 1) or 乙丑 (No. 7)」。`laravel/mcp` 會把 `ValidationException` 轉成 tool error（`InteractsWithResponses::toErrorResponse`），tool 自己也把 `InvalidArgumentException`、`RuntimeException`（`PoemCatalog` 的套組不存在、檔案無效）轉成 `Response::error()`，訊息不依賴 `app.debug`。
- 干支反查：在 `GetPoemByGanzhi` 內對 1–60 建 `Stick::ganzhi() → number` 的對照表，不改 `Stick`。
- 查詢結果：`Response::structured([...(new PoemResource($poem))->resolve(), 'published' => $poem->published])`，與 `/ritual/fortune` 共用同一份欄位定義。
- `validate-poems`：`['set', 'valid', 'pending', 'draft', 'published', 'unreviewed', 'errors']`；讀不到檔案或 JSON 壞掉才是 tool error。
- 測試資料夾：PBT 在暫存資料夾寫入改壞的籤詩檔，以 `app()->instance(PoemCatalog::class, new PoemCatalog(new PoemValidator, $dir))` 讓 tool 讀它；測試結束刪掉暫存資料夾。
- MCP-REQ-005：1–60 窮舉（同時用 `Property::forAll` 隨機加前後空白、tab、全形空白以外的 ASCII 空白，200 組）。
- MCP-REQ-006／007 PBT：generator 產生缺少、數字字串、小數、布林、null、陣列、0、61、負數、大整數；干支則產生 0–4 個隨機漢字、天干地支陰陽錯配、顛倒、ASCII 字串，排除剛好合法的組合；每組都必須 `assertHasErrors()` 且沒有 structured content。各 300 組。
- MCP-REQ-009 PBT：從真實檔案出發，每組隨機套用 1–4 個破壞（改籤號、改干支、改狀態、刪詩句、詩句改成 6 字、譯文改成 3 行、`reviewed` 改成字串、英文加 "God"、刪掉一首），比對 tool 的 `errors` 與 `PoemValidator::errors()`、數量與手算結果。200 組。
- MCP-REQ-010 PBT：隨機把每首的 `reviewed` 設成 true／false，比對列表。200 組。
- MCP-REQ-011：PBT 產生 1–10 次隨機 tool 呼叫（含不合法參數），呼叫前後比對 `resources/poems/` 每個檔案的 sha256；arch test `expect('App\Mcp')->not->toUse([PoemFile::class, 'file_put_contents', 'fopen', 'unlink', 'rename', 'Illuminate\Support\Facades\DB', 'Illuminate\Support\Facades\Storage', 'Illuminate\Support\Facades\Http'])`。
- MCP-REQ-001：`Laravel\Mcp\Client::local(PHP_BINARY, ['artisan', 'mcp:start', 'oracle-poems'])` 真的啟動 process，列出 tools 並比對名稱與 annotations，再呼叫一次 `get-poem-by-number`（number 1）確認回傳「甲子」。若 client 在測試環境無法啟動，改用 Symfony Process 寫入 JSON-RPC 行並讀回。
- MCP-REQ-002：`Route::getRoutes()` 沒有 action 屬於 `Laravel\Mcp` 的路由；`routes/ai.php` 原始碼沒有 `Mcp::web`；`composer.json` 的 `laravel/mcp` 只在 `require-dev`。
- MCP-REQ-003：README 含 `mcp:start oracle-poems` 與四個 tool 名稱。
- 刻意植入錯誤：讓 `GetPoemByNumber` 接受 `number` 字串、讓 `ValidatePoems` 漏掉一條錯誤、讓干支對照表錯一位，確認對應 PBT 失敗並回報 seed，之後還原。
- 使用者手動設定（agent 不能寫 `.kiro/settings/`），加進 `.kiro/settings/mcp.json` 的 `mcpServers`：

```json
"oracle-poems": {
  "command": "php",
  "args": ["artisan", "mcp:start", "oracle-poems"],
  "disabled": false,
  "autoApprove": ["get-poem-by-number", "get-poem-by-ganzhi", "validate-poems", "list-unreviewed-poems"]
}
```

## 步驟

- [x] 1. 安裝與註冊：`composer require --dev laravel/mcp:^1.3`、`routes/ai.php`、`PoemServer`
  - _Requirements: MCP-REQ-001, MCP-REQ-002_
- [x] 2. 查詢 tool：`GetPoemByNumber`、`GetPoemByGanzhi`、`PoemPayload`（輸入驗證、套組、錯誤訊息）
  - _Requirements: MCP-REQ-004, MCP-REQ-005, MCP-REQ-006, MCP-REQ-007, MCP-REQ-008_
- [x] 3. 檢查 tool：`ValidatePoems`、`ListUnreviewedPoems`
  - _Requirements: MCP-REQ-008, MCP-REQ-009, MCP-REQ-010_
- [x] 4. 測試（範例、PBT、arch、stdio 整合）與刻意植入錯誤
  - _Requirements: MCP-REQ-001, MCP-REQ-002, MCP-REQ-004, MCP-REQ-005, MCP-REQ-006, MCP-REQ-007, MCP-REQ-008, MCP-REQ-009, MCP-REQ-010, MCP-REQ-011_
- [ ] 5. README 設定說明；請使用者把 `oracle-poems` 加進 `.kiro/settings/mcp.json`，由 Kiro 實際呼叫四個 tool 各一次並記錄
  - _Requirements: MCP-REQ-003, MCP-REQ-001_
