# Requirements Document：deployment

> AI-DLC intent：`aidlc/spaces/default/intents/261204-deployment/`（正本：`inception/requirements-analysis/requirements.md`，與本檔內容相同）
> 依據：D-18、D-22、intent backlog #18、BOOT-REQ-011、BOOT-REQ-020、BOOT-REQ-021、SHAKE-REQ-009、HTTP-REQ-009；Q1–Q10（Kiro 代為決定）
> 測試：`tests/Unit/Deployment/ProductionChecksTest.php`（評估器的 property-based test）、`tests/Feature/Deployment/CheckProductionCommandTest.php`（不洩漏密鑰的 property-based test）、`tests/Feature/Deployment/DeploymentFilesTest.php`、`tests/Feature/Deployment/DatabasePortabilityTest.php`（姓名的 property-based test；在 `mysql` CI job 以 MySQL 執行）、`tests/Feature/Deployment/ProxyAndHttpsTest.php`（偽造 `X-Forwarded-For` 的 property-based test）、`tests/Feature/Deployment/ConfigCacheTest.php`（在暫存路徑執行 `optimize`）

## Introduction

正式環境由使用者在自己的機器上部署到 MySQL（D-18、D-22）。repo 是公開的，所以本 spec 只放與平台無關的準備：一份照著做的檢查清單、一個能在正式機器上驗證設定的 artisan 指令、在 CI 用 MySQL 跑整套測試，以及代理與 HTTPS 的設定開關。不放任何主機、帳號、密碼或平台設定。評審免費測試到 2027-01-29，正式環境不需要任何付費 API 金鑰。

## Requirements

### Requirement 1：檢查清單文件

#### Acceptance Criteria

1. `DEPL-REQ-001` THE repo SHALL 有 `docs/deployment.md`，依序寫出：伺服器需求（PHP 8.2 以上與必要 extension、MySQL 8.4、只在建置時需要的 Node 20 以上）、建置指令（`composer install --no-dev --optimize-autoloader`、`npm ci`、`npm run build`）、首次設定（`php artisan key:generate`、`php artisan migrate --force`）、每次更新（`php artisan migrate --force`、`php artisan optimize`、`php artisan app:check-production`）、必要環境變數、web root 指向 `public/`、`storage/` 與 `bootstrap/cache/` 可寫，以及不需要 queue worker 與 cron。
2. `DEPL-REQ-002` THE 文件的必要環境變數清單 SHALL 不含任何付費 API 金鑰；THE 文件 SHALL 列出 `app:check-production` 的每一個檢查項目 key，且與檢查指令的項目完全相同（不多也不少）。
3. `DEPL-REQ-003` THE `docs/deployment.md`、`.env.example` 與 `.github/workflows/ci.yml` SHALL 不包含 `127.0.0.1` 以外的 IP 位址、非空的密碼值或部署平台帳號；其中網址與 email 的主機 SHALL 只有 `localhost`、`example.com` 與 `laravel.com`（官方文件連結）。

### Requirement 2：正式環境設定檢查

#### Acceptance Criteria

1. `DEPL-REQ-004` WHEN 執行 `php artisan app:check-production`, THE 指令 SHALL 依固定順序對每個檢查項目輸出 key 與 `pass`、`warn` 或 `fail`；IF 任何一項是 `fail`, THEN THE 指令 SHALL 以 exit code 1 結束，否則以 0 結束；WHERE 加上 `--json`, THE 指令 SHALL 輸出同樣內容的 JSON。
2. `DEPL-REQ-005` FOR ANY 設定事實的組合, THE 評估器 SHALL 與獨立的規則模型給出相同的每項結果：`fail` 條件為 `APP_ENV` 不是 `production`、`APP_DEBUG` 為 true、`APP_KEY` 未設定或不符合 cipher、`APP_URL` 不是 `https://`、預設資料庫 driver 不是 `mysql` 或 `mariadb`、連不上資料庫、有未執行的 migration、session driver 是 `array` 或 `cookie`、`SESSION_SECURE_COOKIE` 不是 true、cache store driver 是 `array` 或 `null`、預設籤詩集已發布的籤詩不是 60 首、`public/build/manifest.json` 不存在、缺少必要 PHP extension；`warn` 條件為 `LOG_LEVEL` 是 `debug`、未設定 `TRUSTED_PROXIES`；其餘為 `pass`。
3. `DEPL-REQ-006` FOR ANY `APP_KEY`、資料庫帳號、密碼與主機的值, THE 指令的輸出（一般與 `--json`）SHALL 不包含這些值。
4. `DEPL-REQ-007` WHEN 執行環境符合文件的全部設定, THE 指令 SHALL 全部 `pass` 並以 0 結束；THE 檢查項目 SHALL 不包含任何付費 API 的設定（沒有任何 API 金鑰時也能全部 `pass`）。

### Requirement 3：MySQL

#### Acceptance Criteria

1. `DEPL-REQ-008` THE `.github/workflows/ci.yml` SHALL 有一個 `mysql` job，使用 `mysql:8.4` service container 與 `MYSQL_ALLOW_EMPTY_PASSWORD`，以 `DB_CONNECTION=mysql` 依序執行 `php artisan migrate --force`、`php artisan migrate:rollback --force`、`php artisan migrate --force` 與 `composer test`；THE workflow SHALL 仍然符合 BOOT-REQ-020 與 BOOT-REQ-021（不使用 `secrets.`、不出現 deploy 字樣），且不寫入任何非空的資料庫密碼。
2. `DEPL-REQ-009` THE 整套測試 SHALL 在 SQLite 與 MySQL 8.4 上都通過；所有 migration SHALL 能在兩者上執行 `up`、全部 `down`、再 `up`。
3. `DEPL-REQ-010` WHILE session driver 與 cache store 都是 `database`, THE 一輪儀式（開始、抽籤、擲筊到聖筊、取籤詩、分享）SHALL 正常完成，並在 `sessions`、`cache`（`throttle:ritual` 的計數）與 `readings` 資料表留下資料。
4. `DEPL-REQ-011` FOR ANY 1–40 個字元的姓名（含中文與 emoji 等 4 位元組字元）, THE 分享 SHALL 在目前的資料庫連線上把姓名存進 `readings`，分享頁 SHALL 顯示完全相同的姓名。

### Requirement 4：代理與 HTTPS

#### Acceptance Criteria

1. `DEPL-REQ-012` IF 未設定 `TRUSTED_PROXIES`, THEN FOR ANY 偽造的 `X-Forwarded-For`, THE `throttle:ritual` SHALL 依連線的來源位址計數（同一來源第 31 個請求回 429）；WHERE `TRUSTED_PROXIES` 包含連線的來源位址, THE `throttle:ritual` SHALL 依 `X-Forwarded-For` 的訪客位址分別計數。
2. `DEPL-REQ-013` WHERE `APP_URL` 以 `https://` 開頭, THE 產生的網址（分享連結、Vite 資源）SHALL 使用 `https`；否則 SHALL 維持請求的 scheme。

### Requirement 5：設定快取與 `.env.example`

#### Acceptance Criteria

1. `DEPL-REQ-014` THE `config/` 以外的 PHP 程式 SHALL 不呼叫 `env()`；WHEN 在暫存的快取路徑執行 `php artisan optimize`, THE 指令 SHALL 成功，之後 `app:check-production` SHALL 讀到快取的設定，而不是之後才改變的環境變數。
2. `DEPL-REQ-015` THE `.env.example` SHALL 保持本機預設值（`DB_CONNECTION=sqlite`、`APP_KEY=` 空白），並以註解列出正式環境要改的變數：`APP_ENV=production`、`APP_DEBUG=false`、`https://` 的 `APP_URL`、`DB_CONNECTION=mysql` 與 `DB_*`（密碼留空）、`SESSION_SECURE_COOKIE=true`、`TRUSTED_PROXIES`、`LOG_LEVEL`。
