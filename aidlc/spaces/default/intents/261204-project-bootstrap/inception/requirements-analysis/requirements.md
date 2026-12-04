# Requirements Document：project-bootstrap

> AI-DLC intent：`aidlc/spaces/default/intents/261204-project-bootstrap/`（正本：`inception/requirements-analysis/requirements.md`）
> Kiro spec 鏡像：`.kiro/specs/project-bootstrap/requirements.md`
> 決定來源：`inception/requirements-analysis/requirements-analysis-questions.md`（Q1–Q10）

## Introduction

建立 Oracle Sticks 的 Laravel 12 專案骨架，讓後續 18 個 spec 有可以測試、檢查、建置的基礎。本 spec 只處理骨架與工具，不包含任何儀式功能。

## Glossary

- **專案**：repo 根目錄的 Laravel 應用程式。
- **品質檢查**：Pint 格式檢查、Larastan 靜態分析、Pest 測試、前端建置四項。
- **CI**：GitHub Actions workflow。

## Requirements

### Requirement 1：Laravel 12 骨架

**User Story:** 身為開發者，我要在 repo 根目錄有一個 Laravel 12 專案，以便後續 spec 在上面實作。

#### Acceptance Criteria

1. `BOOT-REQ-001` THE 專案 SHALL 在 repo 根目錄使用 `laravel/framework` 12.x，`composer.json` 的 PHP 需求為 `^8.2`。
2. `BOOT-REQ-002` WHEN 骨架檔案搬入 repo 根目錄, THE 建立流程 SHALL 保持 `.kiro/` 與 `aidlc/` 底下的所有檔案內容不變。
3. `BOOT-REQ-003` THE 專案 SHALL 將 `APP_NAME` 設為 `"Oracle Sticks"`，`APP_LOCALE` 與 `APP_FALLBACK_LOCALE` 設為 `en`。

### Requirement 2：測試

**User Story:** 身為開發者，我要用 Pest 寫測試，以便之後的規則都有自動驗證。

#### Acceptance Criteria

1. `BOOT-REQ-004` THE 專案 SHALL 使用 Pest 4 與 `pestphp/pest-plugin-laravel` 作為測試框架。
2. `BOOT-REQ-005` WHEN 開發者執行 `composer test`, THE 測試套件 SHALL 全部通過。
3. `BOOT-REQ-006` WHILE 測試執行中, THE 專案 SHALL 使用 SQLite in-memory 資料庫。

### Requirement 3：程式碼品質

**User Story:** 身為開發者，我要有一致的格式與靜態分析，以便 hook 與 CI 能自動檢查。

#### Acceptance Criteria

1. `BOOT-REQ-007` WHEN 開發者執行 `composer lint`, THE 專案 SHALL 以 Pint 檢查格式，有任何不符時以非零狀態結束。
2. `BOOT-REQ-008` WHEN 開發者執行 `composer analyse`, THE 專案 SHALL 以 Larastan level 6 分析 `app/`，沒有錯誤時以零狀態結束。

### Requirement 4：前端建置

**User Story:** 身為開發者，我要有可用的前端建置流程，以便之後加入 Alpine.js 與 three.js。

#### Acceptance Criteria

1. `BOOT-REQ-009` WHEN 開發者執行 `npm run build`, THE 專案 SHALL 以 Vite 成功產生建置檔，且保留 Laravel 預設的 Tailwind CSS 設定。
2. `BOOT-REQ-010` THE 專案 SHALL NOT 在本 spec 安裝 Alpine.js 或 three.js。

### Requirement 5：本機資料庫

**User Story:** 身為開發者，我要在本機用 SQLite 開發，不需要安裝資料庫伺服器。

#### Acceptance Criteria

1. `BOOT-REQ-011` THE 專案 SHALL 在本機使用 `database/database.sqlite` 作為預設資料庫。
2. `BOOT-REQ-012` WHEN 開發者執行 `php artisan migrate`, THE 專案 SHALL 在 SQLite 上成功執行所有預設 migration。

### Requirement 6：Laravel Boost MCP

**User Story:** 身為開發者，我要 Kiro 能透過 Laravel Boost 查到真實的 Laravel 文件與應用程式資訊。

#### Acceptance Criteria

1. `BOOT-REQ-013` THE 專案 SHALL 以 dev 相依套件安裝 `laravel/boost`。
2. `BOOT-REQ-014` THE 專案 SHALL 在 `.kiro/settings/mcp.json` 註冊名為 `laravel-boost` 的 MCP server，指令為 `php artisan boost:mcp`。
3. `BOOT-REQ-015` THE 專案 SHALL NOT 產生或 commit Boost 的 `AGENTS.md`、`CLAUDE.md`、`.mcp.json` 等其他 agent 的指引檔。

### Requirement 7：版本控制規則

**User Story:** 身為開發者，我要確保 `.kiro/` 永遠進 git、密鑰永遠不進 git，因為 repo 是公開的。

#### Acceptance Criteria

1. `BOOT-REQ-016` IF 任何 `.gitignore` 規則使 `.kiro/` 底下的檔案被忽略, THEN THE 測試套件 SHALL 失敗。
2. `BOOT-REQ-017` THE 專案 SHALL 讓 `.env` 被 git 忽略，且 `.env.example` 不含任何密鑰值（`APP_KEY` 為空）。

### Requirement 8：首頁與健康檢查

**User Story:** 身為訪客，我打開網站時看到 Oracle Sticks 的佔位頁，而不是 Laravel 預設頁。

#### Acceptance Criteria

1. `BOOT-REQ-018` WHEN 訪客以 GET 請求 `/`, THE 專案 SHALL 回應 200，頁面標題含 `Oracle Sticks`，內容為英文。
2. `BOOT-REQ-019` WHEN 任何人以 GET 請求 `/up`, THE 專案 SHALL 回應 200。

### Requirement 9：持續整合

**User Story:** 身為評審，我要看到測試在每次 push 時真的被執行。

#### Acceptance Criteria

1. `BOOT-REQ-020` WHEN 有 push 或 pull request, THE CI SHALL 依序執行 `composer lint`、`composer analyse`、`composer test`、`npm run build`，任一項失敗即整體失敗。
2. `BOOT-REQ-021` THE CI SHALL NOT 包含任何部署步驟，也不需要任何 repository secret。
