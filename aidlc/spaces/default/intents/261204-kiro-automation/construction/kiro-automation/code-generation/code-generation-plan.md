# Code Generation Plan：kiro-automation

> AI-DLC intent：`261204-kiro-automation`，Construction 3.5 Code Generation（Unit：kiro-automation）
> 鏡像：「做法」一節 → `.kiro/specs/kiro-automation/design.md`；「步驟」一節 → `.kiro/specs/kiro-automation/tasks.md`
> 需求：`inception/requirements-analysis/requirements.md`（KIRO-REQ-001–027）

## 做法

### 事實依據（kiro.dev，2026-12-04）

| 項目 | 內容 |
|---|---|
| 定義檔 | `.kiro/hooks/*.json`：`{"version":"v1","hooks":[{"name","trigger","matcher"?,"action":{"type":"command"\|"agent","command"\|"prompt"}}]}` |
| 檔案類 trigger | `PostFileCreate`、`PostFileSave`、`PostFileDelete`；`matcher` 是對檔案路徑的 regex；只對 agent 的修改觸發；command 可用 `{{filePath}}` |
| 工具類 trigger | `PreToolUse`（exit 2 擋下，STDERR 回給 agent）、`PostToolUse`；`matcher` 可用分類 `write`、`shell` |
| 其他 | `Stop`（無 matcher）、`PostTaskExec`（spec task 完成後） |
| command 失敗 | 非 0（PreToolUse 的 2 除外）視為 hook 失敗，STDERR 交給 agent，操作照常進行 |

文件沒有完整列出各 trigger 的 STDIN 欄位，所以腳本要容錯：檔案路徑優先用命令列參數（`{{filePath}}`），其次從 STDIN 的 `tool_input.path`、`file_path`、`path` 取得。build-and-test 時用真實觸發驗證。

### 目錄

```
.kiro/hooks/
  php-quality.json          H1  PostFileSave
  repo-guard.json           H2  PreToolUse（write）
  spec-test-skeleton.json   H3  PostFileSave
  migration-reminder.json   H4  PostFileCreate（agent 動作）
  usage-log.json            H5  PostToolUse（write、shell）、Stop、PostTaskExec
  bin/
    lib.php                 共用：讀事件、相對路徑、寫日誌、計時
    php-quality.php
    repo-guard.php
    spec-test-skeleton.php
    usage-log.php
    usage-report.php
.kiro/logs/usage.jsonl
```

### 共用設計

- **兩個環境變數讓測試可以隔離**：`KIRO_REPO_ROOT`（預設為腳本往上兩層）與 `KIRO_USAGE_LOG`（預設 `.kiro/logs/usage.jsonl`）。Pest 測試把它們指向暫存目錄，不會污染真實日誌。
- **H1 的 `KIRO_HOOK_DRY_RUN=1`**：只輸出會執行的指令，不真的跑 Pint / Pest，避免測試裡再遞迴執行整個測試套件。
- **容錯**（KIRO-REQ-007）：任何例外或缺欄位都記錄 `error` 並以 0 結束；H2 在無法判斷時放行（只擋確定違規的修改）。
- **日誌隱私**（KIRO-REQ-024）：`lib.php` 只接受固定欄位；路徑一律轉成相對路徑，repo 外的路徑記成 `(outside)`。

### H2 判斷 `.gitignore` 的方式

只有根目錄 `.gitignore` 和 `.kiro/` 內的 `.gitignore` 能影響 `.kiro/` 的路徑，其他位置的 `.gitignore` 直接放行。對這兩種目標：

1. 算出修改後的內容（`fs_write` 用 `text`；`str_replace` 讀現有檔案並套用 `oldStr` → `newStr`）。
2. 在暫存目錄 `git init`，放入修改後的 `.gitignore`，以 `git -c core.excludesFile=/dev/null check-ignore --no-index` 檢查 `.kiro/` 現有檔案與 BOOT-REQ-016 的探測路徑。
3. 有任何一條被忽略就 exit 2。

### H3 產生的檔案

`tests/Feature/Pending/<SpecStudly>PendingTest.php`，每行一個 `it('<ID>: <驗收條件文字>')->todo();`。判斷「已有測試」的方式：`tests/` 中（排除 `tests/Feature/Pending/`）出現該 ID 字串。

### Steering 內容重點

| 檔案 | 「永遠不要」範例 |
|---|---|
| ritual-rules.md | 前端產生結果、接受前端送來的結果、改權重、立筊算次數、文案用 "God" |
| laravel-conventions.md | 憑記憶寫 Laravel API（要用 Boost `search-docs`）、資料庫專屬 SQL、在測試外呼叫 `random_int`、在 runtime 呼叫 LLM、寫 `.env` |
| poem-format.md | 轉載現代白話解籤、改動原詩用字、自行編排干支順序 |

每條標註對應的 hook 或測試（例如 H2、BOOT-REQ-016、之後 spec 的 PBT）。

### 需求與驗證對照

| 需求 | 驗證方式 |
|---|---|
| KIRO-REQ-001–005 | Pest：讀 steering 的 front matter 與必要段落 |
| KIRO-REQ-006 | Pest：每個定義檔是合法 v1、name 唯一、trigger 在允許清單、command 指向存在的腳本 |
| KIRO-REQ-007 | Pest：各腳本餵入空字串與錯誤 JSON |
| KIRO-REQ-008 | 本表中各腳本的 Pest 測試本身 |
| KIRO-REQ-009–012 | Pest（dry run）：測試檔、對應類別、退回全套、略過目錄；一次真實 Pint 檢查 |
| KIRO-REQ-013–015 | Pest：`.env`、`.env.production`、`.env.example`、會忽略 `.kiro` 的 `.gitignore`、無害的 `.gitignore`、`str_replace` |
| KIRO-REQ-016–019 | Pest：暫存 repo 中的 requirements.md 與 tests；冪等；全部覆蓋時刪除 |
| KIRO-REQ-020 | Pest：定義檔的 trigger、matcher、agent prompt 內容 |
| KIRO-REQ-021–024 | Pest：日誌欄位、結果值、不含絕對路徑與使用者名稱 |
| KIRO-REQ-025 | Pest：以固定日誌執行 usage-report |
| KIRO-REQ-026 | BOOT-REQ-016 測試 + `git ls-files .kiro/logs/usage.jsonl` |
| KIRO-REQ-027 | Pest：project-rules.md 含規定 |
| 真實觸發 | build-and-test：由 agent 實際修改檔案觸發 H1–H5，以使用日誌為證據 |

## 步驟

- [x] 1. 共用函式庫與日誌
  - `.kiro/hooks/bin/lib.php`：讀 STDIN 事件、取得路徑、轉相對路徑、寫一行日誌、計時；`KIRO_REPO_ROOT`、`KIRO_USAGE_LOG`
  - 建立 `.kiro/logs/usage.jsonl`（空檔）
  - _Requirements: KIRO-REQ-007, KIRO-REQ-021, KIRO-REQ-023, KIRO-REQ-024, KIRO-REQ-026_
- [x] 2. H2 repo-guard
  - `repo-guard.php`、`repo-guard.json`（PreToolUse、matcher `write`）與 Pest 測試
  - _Requirements: KIRO-REQ-013, KIRO-REQ-014, KIRO-REQ-015_
- [x] 3. H1 php-quality
  - `php-quality.php`、`php-quality.json`（PostFileSave、matcher 限定五個目錄的 `.php`）與 Pest 測試
  - _Requirements: KIRO-REQ-009, KIRO-REQ-010, KIRO-REQ-011, KIRO-REQ-012_
- [x] 4. H3 spec-test-skeleton
  - `spec-test-skeleton.php`、`spec-test-skeleton.json` 與 Pest 測試
  - _Requirements: KIRO-REQ-016, KIRO-REQ-017, KIRO-REQ-018, KIRO-REQ-019_
- [x] 5. H4 migration-reminder
  - `migration-reminder.json`（PostFileCreate、agent 動作）與 Pest 測試
  - _Requirements: KIRO-REQ-020_
- [x] 6. H5 使用日誌與報表
  - `usage-log.php`（模式：tool、stop、task；task 模式跑 `composer lint` 與 `composer test`）、`usage-log.json`、`usage-report.php` 與 Pest 測試
  - _Requirements: KIRO-REQ-021, KIRO-REQ-022, KIRO-REQ-025_
- [x] 7. 定義檔驗證測試
  - 所有 `.kiro/hooks/*.json` 的格式、名稱唯一、trigger、腳本存在；所有腳本的容錯測試
  - _Requirements: KIRO-REQ-006, KIRO-REQ-007, KIRO-REQ-008_
- [x] 8. Steering
  - 新增 ritual-rules.md、laravel-conventions.md、poem-format.md（含「永遠不要」）；structure.md 改 `manual`；project-rules.md 加入 spec task 執行方式；Pest 測試
  - _Requirements: KIRO-REQ-001, KIRO-REQ-002, KIRO-REQ-003, KIRO-REQ-004, KIRO-REQ-005, KIRO-REQ-027_
- [x] 9. 全部檢查
  - `composer lint`、`composer analyse`、`composer test`、`npm run build` 全部通過
  - _Requirements: 全部_
