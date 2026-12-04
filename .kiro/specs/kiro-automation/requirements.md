# Requirements Document：kiro-automation

> AI-DLC intent：`aidlc/spaces/default/intents/261204-kiro-automation/`（正本：`inception/requirements-analysis/requirements.md`）
> Kiro spec 鏡像：`.kiro/specs/kiro-automation/requirements.md`
> 決定來源：`inception/requirements-analysis/requirements-analysis-questions.md`（Q1–Q8，全部依建議）

## Introduction

建立專案的 steering 與 agent hooks，讓專案規則由「寫在文件裡」變成「自動執行與記錄」。hook 的動作都用 PHP 腳本實作並有 Pest 測試；使用日誌提供心得文所需的實際數據。本 spec 不包含籤詩驗證 hook（H6，於 poem-catalog spec 實作）。

## Glossary

- **hook 定義檔**：`.kiro/hooks/*.json`，Kiro v1 格式（`version`、`hooks[].name`、`trigger`、`matcher`、`action`）。
- **hook 腳本**：`.kiro/hooks/bin/*.php`，由 hook 定義檔的 command 呼叫，從 STDIN 讀取事件 JSON。
- **使用日誌**：`.kiro/logs/usage.jsonl`，每行一個 JSON 物件。
- **相對路徑**：相對於 repo 根目錄的路徑。

## Requirements

### Requirement 1：Steering 檔案

**User Story:** 身為開發者，我要 Kiro 在對的時機載入對的規則，並看到違規的具體例子。

#### Acceptance Criteria

1. `KIRO-REQ-001` THE 專案 SHALL 有 `.kiro/steering/ritual-rules.md`，front matter 為 `inclusion: always`，內容包含：擲筊單片權重 199 : 199 : 2、每輪最多 3 次抽籤、立筊不計次數、四種結果的中英文案、結果只由伺服器產生。
2. `KIRO-REQ-002` THE 專案 SHALL 有 `.kiro/steering/laravel-conventions.md`，front matter 為 `inclusion: fileMatch`，`fileMatchPattern` 涵蓋 `app/**`、`routes/**`、`database/**`、`tests/**`、`config/**`。
3. `KIRO-REQ-003` THE 專案 SHALL 有 `.kiro/steering/poem-format.md`，front matter 為 `inclusion: fileMatch`，`fileMatchPattern` 為 `resources/poems/**`，內容包含 60 首、四句七言、干支順序規則、只使用公有領域原詩。
4. `KIRO-REQ-004` THE ritual-rules、laravel-conventions、poem-format 三份 steering SHALL 各有「永遠不要」一節，每條規則附「錯誤寫法 → 正確寫法」範例，並標註會擋下它的 hook 或測試。
5. `KIRO-REQ-005` THE `.kiro/steering/structure.md` SHALL 改為 `inclusion: manual`。

### Requirement 2：Hook 定義與腳本

**User Story:** 身為評審，我要看到 hook 有明確的觸發條件、真的會執行，並且有測試證明。

#### Acceptance Criteria

1. `KIRO-REQ-006` THE 專案 SHALL 在 `.kiro/hooks/` 以 Kiro v1 格式定義 H1–H5，每個 hook 有唯一 `name`、合法 `trigger`，command 類 hook 呼叫 `.kiro/hooks/bin/` 底下的 PHP 腳本。
2. `KIRO-REQ-007` WHEN hook 腳本收到格式錯誤或缺欄位的 STDIN, THE 腳本 SHALL 以 0 結束且不阻擋任何操作，並在使用日誌記錄 `error` 結果。
3. `KIRO-REQ-008` THE 每個 hook 腳本 SHALL 有 Pest 測試，以範例事件 JSON 作為 STDIN 執行腳本，檢查 exit code、輸出與日誌內容。

### Requirement 3：H1 php-quality

**User Story:** 身為開發者，我要 agent 每次改 PHP 檔後立刻知道格式或測試有沒有壞掉。

#### Acceptance Criteria

1. `KIRO-REQ-009` WHEN agent 儲存 `app/`、`routes/`、`database/`、`config/`、`tests/` 底下的 `.php` 檔, THE H1 SHALL 對該檔執行 Pint 格式檢查，並執行相關的 Pest 測試。
2. `KIRO-REQ-010` THE H1 SHALL 以下列規則選擇相關測試：存的是測試檔就執行該檔；否則執行 `tests/` 中提到該類別名稱的測試檔；都沒有就執行整個測試套件。
3. `KIRO-REQ-011` IF 格式檢查或測試失敗, THEN THE H1 SHALL 以非零狀態結束，並在 STDERR 列出失敗的檔案與測試名稱，讓 agent 修正。
4. `KIRO-REQ-012` WHEN agent 儲存 `vendor/`、`storage/`、`bootstrap/cache/` 或其他目錄的檔案, THE H1 SHALL 不執行任何檢查。

### Requirement 4：H2 repo-guard

**User Story:** 身為開發者，我要在 agent 寫檔之前擋下會洩漏密鑰或讓 `.kiro` 被忽略的修改。

#### Acceptance Criteria

1. `KIRO-REQ-013` WHEN agent 的寫檔工具目標是 `.env` 或 `.env.*`（`.env.example` 除外）, THE H2 SHALL 以 exit code 2 擋下，並在 STDERR 說明原因。
2. `KIRO-REQ-014` WHEN agent 的寫檔工具目標是任何 `.gitignore`, THE H2 SHALL 依修改後的內容判斷，若會讓 `.kiro/` 底下任一檔案或探測路徑被 git 忽略，就以 exit code 2 擋下。
3. `KIRO-REQ-015` WHEN 寫檔工具的目標不屬於上述情況, THE H2 SHALL 以 0 結束，不影響工具執行。

### Requirement 5：H3 spec-test-skeleton

**User Story:** 身為開發者，我要每條新需求自動有一個待完成的測試，避免需求沒被測到。

#### Acceptance Criteria

1. `KIRO-REQ-016` WHEN agent 儲存 `.kiro/specs/<spec>/requirements.md`, THE H3 SHALL 找出檔案中所有 `<代碼>-REQ-<NNN>` 需求 ID。
2. `KIRO-REQ-017` THE H3 SHALL 為每個在 `tests/` 中尚未出現的需求 ID，在 `tests/Feature/Pending/<Spec>PendingTest.php` 產生一個 Pest `todo` 測試，測試名稱為需求 ID 與該條驗收條件的文字。
3. `KIRO-REQ-018` WHEN 所有需求 ID 都已出現在其他測試中, THE H3 SHALL 刪除該 spec 的 pending 測試檔。
4. `KIRO-REQ-019` THE H3 SHALL 是冪等的：同一份 requirements.md 連續處理兩次，產生的檔案內容相同。

### Requirement 6：H4 migration-reminder

**User Story:** 身為開發者，我要 agent 新增 migration 時記得處理 SQLite 與 MySQL 的差異。

#### Acceptance Criteria

1. `KIRO-REQ-020` WHEN agent 新增 `database/migrations/*.php`, THE H4 SHALL 以 agent 類動作提醒：只用兩種資料庫都支援的欄位型別、`down()` 必須可回復、要有 migrate 測試。

### Requirement 7：H5 使用日誌與報表

**User Story:** 身為參賽者，我要用實際紀錄的數字寫心得文。

#### Acceptance Criteria

1. `KIRO-REQ-021` WHEN agent 使用寫檔或 shell 工具、完成一個 spec task、或結束一輪回應, THE H5 SHALL 在使用日誌新增一行，欄位為 `ts`、`hook`、`event`、`tool`、`path`（相對路徑，可為空）、`outcome`。
2. `KIRO-REQ-022` WHEN 一個 spec task 執行完成, THE H5 SHALL 執行 `composer lint` 與 `composer test`，在日誌記錄結果，失敗時以非零狀態結束讓 agent 看到。
3. `KIRO-REQ-023` THE H1、H2、H3 SHALL 在使用日誌記錄各自的結果（`pass`、`fail`、`block`、`allow`、`generated`、`skip`、`error`）與耗時毫秒數。
4. `KIRO-REQ-024` THE 使用日誌 SHALL NOT 包含提示詞內容、檔案內容、工具輸入中除路徑以外的值、絕對路徑或使用者名稱。
5. `KIRO-REQ-025` WHEN 開發者執行 `php .kiro/hooks/bin/usage-report.php`, THE 專案 SHALL 輸出統計：各 hook 觸發次數、H1 失敗比例、H2 擋下次數、spec task 第一次就通過檢查的比例。
6. `KIRO-REQ-026` THE `.kiro/logs/usage.jsonl` SHALL 被 git 追蹤（BOOT-REQ-016 已確保不被忽略）。

### Requirement 8：執行方式

**User Story:** 身為評審，我要看到 spec task 是用 Kiro 的 spec task 功能執行的。

#### Acceptance Criteria

1. `KIRO-REQ-027` THE `.kiro/steering/project-rules.md` SHALL 規定：從 rng-engine spec 起，`tasks.md` 的 task 以 Kiro 的 spec task 執行功能逐項執行；對話用於提問、撰寫 spec 與核准。
