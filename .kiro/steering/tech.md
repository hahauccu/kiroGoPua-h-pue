---
inclusion: always
---

# 技術

> 同步來源：`aidlc/spaces/default/intents/261204-oracle-sticks-scope/ideation/intent-capture/intent-statement.md`

## 已確認

- **框架**：Laravel 12，不用 starter kit（沒有帳號）。
- **前端**：Blade + Alpine.js + three.js，用 Vite 打包。後端提供 JSON 端點；前端只送出動作（例如「擲筊」），再播放伺服器回傳的結果。
- **資料庫**：本機 SQLite；正式環境 MySQL，由使用者自行部署，細節不進 repo。
- **PHP**：本機為 8.3.4（Laravel 12 需要 8.2 以上）。可用 extension：pdo_sqlite、pdo_mysql、pdo_pgsql、intl、mbstring、gmp、bcmath。
- **Node**：本機 v20.19.6，npm 11.8.0。
- **測試**：Pest，包含 property-based test。先試 Kiro spec 內建的 PBT；不支援 PHP 時改用 Pest 搭配自寫 generator。
- **RNG**：只在伺服器端。正式環境用 `Random\Randomizer` + `Random\Engine\Secure`；測試注入固定 seed 的引擎，讓失敗可以重現。
- **擲筊機率**：每片筊獨立，平面朝上 : 凸面朝上 : 立起 = 199 : 199 : 2（`random_int(0, 399)`）。
- **LLM**：只在 build time 使用，runtime 不呼叫付費 LLM。
- **Laravel 文件**：使用 Laravel Boost MCP，在 `project-bootstrap` 安裝。

## 永遠不要

- 永遠不要在前端產生或決定抽籤、擲筊結果，也不要接受前端送來的結果、seed 或機率。
- 永遠不要在 runtime 程式碼呼叫付費 LLM API。

## 已安裝版本（project-bootstrap）

Laravel Framework 12.75.0、Pest 4.7.8、Larastan 3.15.0（PHPStan 2.4.0，level 6）、Laravel Boost 2.11.1、Composer 2.11.3。

前端（scene-foundation）：three 0.187.0（鎖定）、alpinejs 3.17.6，由 Vite 打包，不從 CDN 載入。前端純函式模組由 Pest 透過 `runJs()`（`tests/js/harness.mjs`）在 Node 執行測試，不另裝 JS 測試框架。

- `composer.json` 要求 PHP `^8.2`，但 Pest 4（dev）需要 8.3。正式環境用 `composer install --no-dev` 可在 8.2 執行；開發與 CI 用 8.3。

## 指令

`composer lint`、`composer analyse`、`composer test`、`npm run build`。CI 依同樣順序執行，另有 `mysql` job 在 MySQL 8.4 上跑 migration 與整套測試。

正式環境部署前跑 `php artisan app:check-production`（檢查清單見 `docs/deployment.md`）。籤詩查詢與驗證可用開發用 MCP server：`php artisan mcp:start oracle-poems`。

## 已知環境問題

- 在 agent 的 shell 執行 Composer 時若沒有關閉標準輸入會卡住。一律加 `--no-interaction` 並把標準輸入導向 `/dev/null`（例如 `composer install --no-interaction </dev/null`）。
- 使用者的全域 gitignore 排除 `.gitignore` 與 `.env.example` 檔名；這兩個檔案已用 `git add -f` 追蹤，之後的修改會正常進 git。新增其他同名檔案時要記得 `-f`。
- agent 不能寫入 `.kiro/settings/`（Kiro 權限規則）；MCP 設定的變更要請使用者手動處理。
