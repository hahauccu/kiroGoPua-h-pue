# Code Summary：kiro-automation

> Unit：kiro-automation，Construction 3.5 Code Generation
> 計畫：`code-generation-plan.md`（9 / 9 步驟完成，在對話中執行；從 rng-engine 起改用 Kiro spec task 執行）

## Hooks

| 定義檔 | name | trigger | matcher | 動作 |
|---|---|---|---|---|
| `php-quality.json` | php-quality | PostFileSave | `(^\|/)(app\|routes\|database\|config\|tests)/.*\.php$` | `php .kiro/hooks/bin/php-quality.php {{filePath}}` |
| `repo-guard.json` | repo-guard | PreToolUse | `write` | `php .kiro/hooks/bin/repo-guard.php` |
| `spec-test-skeleton.json` | spec-test-skeleton | PostFileSave | `\.kiro/specs/[^/]+/requirements\.md$` | `php .kiro/hooks/bin/spec-test-skeleton.php {{filePath}}` |
| `migration-reminder.json` | migration-reminder | PostFileCreate | `(^\|/)database/migrations/[^/]+\.php$` | agent 提示（SQLite/MySQL、`down()`、migrate 測試） |
| `usage-log.json` | usage-log-write | PostToolUse | `write` | `php .kiro/hooks/bin/usage-log.php tool` |
| | usage-log-shell | PostToolUse | `shell` | 同上 |
| | usage-log-stop | Stop | — | `php .kiro/hooks/bin/usage-log.php stop` |
| | task-checks | PostTaskExec | — | `php .kiro/hooks/bin/usage-log.php task`（跑 `composer lint`、`composer test`） |

腳本：`lib.php`（共用）、`php-quality.php`、`repo-guard.php`、`spec-test-skeleton.php`、`usage-log.php`、`usage-report.php`。

## Steering

| 檔案 | 載入 | 「永遠不要」條數 |
|---|---|---|
| `ritual-rules.md`（新） | always | 5 |
| `laravel-conventions.md`（新） | fileMatch：app、routes、database、tests、config | 5 |
| `poem-format.md`（新） | fileMatch：`resources/poems/**` | 3 |
| `structure.md` | always → manual；內容更新為目前的目錄 | — |
| `project-rules.md` | 新增「spec task 的執行方式」 | — |

每條「永遠不要」都標註擋下它的機制；目前已實作的是 repo-guard、BOOT-REQ-016 測試、migration-reminder、Larastan，其餘標為「待實作」並指出負責的 spec。

## 測試

`tests/Feature/KiroHooks/`：LibTest、RepoGuardTest、PhpQualityTest、SpecTestSkeletonTest、MigrationReminderTest、UsageLogTest、HookDefinitionsTest、SteeringTest。整套 91 passed（404 assertions）。

`tests/Pest.php` 新增 `tempDir()` 與 `runHook()`：以 `KIRO_REPO_ROOT`、`KIRO_USAGE_LOG` 把腳本隔離在暫存目錄。

## 偏離計畫之處

| 項目 | 原因 | 處理 |
|---|---|---|
| `relativePath()` 改為往上找最近的既有目錄 | 測試發現：檔案與其資料夾都還不存在時（新建檔案），舊寫法會誤判為 repo 外 | 修正並由 UsageLogTest、LibTest 覆蓋 |
| Pint 自動修正 3 個測試檔的格式 | 引號與 import 排序 | `vendor/bin/pint` 修正後 `composer lint` 通過 |
| PhpQualityTest 的測試資料 | 測試資料本身含有被搜尋的類別名稱，是測試寫錯，不是腳本錯 | 修正測試資料 |

## 尚未驗證

真實觸發：到目前為止，`.kiro/logs/usage.jsonl` 沒有任何一行，表示 Kiro 還沒載入這些 hook。build-and-test 階段需要使用者在 Agent Hooks 面板確認並啟用後，由 agent 實際觸發。
