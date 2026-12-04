# Requirements Analysis：問題

> Intent：`261204-deployment`（DEPL，精簡路線，加速模式 D-26：Kiro 代為決定）
> 依據：D-18（本機 SQLite、正式 MySQL，使用者部署）、D-22（repo 公開，部署細節不進 repo）、intent backlog #18（「`.env.example`、建置指令、正式環境檢查清單、MySQL 測試；不含平台細節」）、使用者原話「後端走有 db 好了，我在部署，本地可以先用 sqlite」「因為 repo 是公開的，很多我在機器上做就好」；評審免費測試到 2027-01-29，runtime 不依賴付費 API。
> Laravel 12 文件：Deployment（Server Requirements、Optimization、Caching Configuration 的 `env()` 警告）、Requests（Configuring Trusted Proxies）、Migrations（`--force`），以 Boost MCP `search-docs` 查詢（2026-12-04）。另讀 `vendor/laravel/framework/src/Illuminate/Http/Middleware/TrustProxies.php`：未呼叫 `trustProxies()` 時改讀 `config('trustedproxy.proxies')`，可接受逗號分隔字串或 `*`。
> 現況：`.env.example` 為本機預設（`DB_CONNECTION=sqlite`、`SESSION_DRIVER=database`、`CACHE_STORE=database`、`APP_DEBUG=true`）；CI 只有 SQLite 的 `checks` job；BOOT-REQ-021 測試禁止 `ci.yml` 出現 `secrets.` 與 `/deploy/i`；`throttle:ritual` 依 `$request->ip()` 每分鐘 30 次；籤詩是 repo 內的靜態 JSON（`resources/poems/liushi-jiazi.json`），正式環境不需要匯入；沒有 queue job、沒有排程；`APP_DEBUG=true` 時首頁加 `data-scene-debug`（SHAKE-REQ-009）。本機 Docker daemon 在跑，已有 `mysql:8.4` 映像（不需下載）。

## Q1. [Product] 本 spec 的範圍

A. 只做與平台無關的準備：正式環境檢查清單文件、`php artisan app:check-production` 設定檢查指令、CI 的 MySQL job、反向代理與 HTTPS 的設定開關、`.env.example` 的正式環境註解。不放 Dockerfile、Procfile、nginx 設定、部署 workflow 或任何平台帳號（建議，符合 D-22 與使用者「很多我在機器上做就好」）
B. A 再加上 Dockerfile 與 docker-compose
C. 只寫檢查清單文件
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q2. [Developer] 檢查清單放哪裡、用什麼語言

A. `docs/deployment.md`，英文。理由：這是給部署的人照著做的操作文件，與 README 同性質；aidlc 產出物記錄的是決策過程，不是操作手冊。repo 公開、評審讀英文；指令本身與語言無關（建議）
B. 放在 aidlc intent 的產出物內，繁中
C. 直接寫進 README
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q3. [Developer] MySQL 測試怎麼做

A. 在 `.github/workflows/ci.yml` 新增 `mysql` job：GitHub Actions service container `mysql:8.4`（目前的 LTS），`MYSQL_ALLOW_EMPTY_PASSWORD` 加 `MYSQL_DATABASE=testing`，所以 workflow 裡沒有任何密碼字串，也不需要 repo secret；job 以環境變數設 `DB_CONNECTION=mysql`，依序跑 `migrate --force`、`migrate:rollback --force`、`migrate --force`，再跑整套 `composer test`。本機用已有的 `mysql:8.4` 映像以同樣方式重現，指令寫進文件（建議）
B. MySQL job 只跑 migration，不跑測試
C. 只在本機用 Docker 測，不進 CI
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

說明：BOOT-REQ-020 用每個指令第一次出現的位置判斷順序，`mysql` job 放在 `checks` 之後就不影響；BOOT-REQ-021 禁止 `/deploy/i`，所以新 job 的名稱、步驟與註解都不能出現 deploy／deployment 字樣（spec 參照寫需求 ID，例如 `DEPL-REQ-008`）。不需要修改 BOOT 的測試。

## Q4. [Developer] 正式環境設定要不要做成可執行的檢查

A. 做。`php artisan app:check-production`（可加 `--json`）：收集器把設定轉成「事實」（布林值、driver 名稱、數量，不含任何密鑰原文），純函式評估器依固定規則給出每一項 pass／warn／fail；有任何 fail 時 exit 1。評估器用 property-based test 對照獨立的規則模型（建議：清單能在使用者的機器上一鍵驗證，規則本身也可測）
B. 只寫文件清單，靠人工核對
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q5. [Security] 檢查哪些項目、嚴重度

A. fail：`APP_ENV` 不是 production；`APP_DEBUG` 為 true（會顯示錯誤細節並掛上 `window.__oracle`）；`APP_KEY` 未設或長度不符 cipher；`APP_URL` 不是 `https://`；預設資料庫 driver 不是 mysql 或 mariadb；連不上資料庫；有未執行的 migration；session driver 是 `array` 或 `cookie`（cookie session 可被重放舊 cookie，繞過每輪 3 次抽籤上限）；`SESSION_SECURE_COOKIE` 不是 true；cache store 是 `array` 或 `null`（`throttle:ritual` 需要持久的 cache）；預設籤詩集已發布數不是 60；`public/build/manifest.json` 不存在；缺少必要 PHP extension（Laravel 12 Server Requirements 清單加 `pdo_mysql`）。warn：`LOG_LEVEL=debug`；未設定 `TRUSTED_PROXIES`。輸出永遠不印出 `APP_KEY`、資料庫帳號、密碼、主機（建議）
B. 只檢查 `APP_ENV`、`APP_DEBUG`、`APP_KEY`
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q6. [Developer] 反向代理與 HTTPS

A. 新增 `config/trustedproxy.php`（`'proxies' => env('TRUSTED_PROXIES')`），Laravel 內建的 `TrustProxies` middleware 會讀它；預設不設定 = 不信任任何代理，偽造的 `X-Forwarded-For` 不能繞過 `throttle:ritual`。設定後，代理後方的每位訪客才會各自計算 30 次／分鐘，而不是共用代理的 IP。`AppServiceProvider` 在 `app.url` 以 `https://` 開頭時呼叫 `URL::forceHttps()`，讓分享連結與 Vite 資源網址都是 https（建議）
B. 一律 `trustProxies(at: '*')`（沒有代理時，任何人都能偽造 IP 繞過限流）
C. 不處理，交給平台
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q7. [Developer] `.env.example` 怎麼改

A. 維持本機預設值（CI 與 `composer setup` 都複製它，BOOT-REQ-011 要求 `DB_CONNECTION=sqlite`），只在檔案中加上註解形式的正式環境區塊：`APP_ENV=production`、`APP_DEBUG=false`、`APP_URL=https://…`、`DB_CONNECTION=mysql` 與 `DB_*` 佔位（密碼留空）、`SESSION_SECURE_COOKIE=true`、`TRUSTED_PROXIES=`、`LOG_LEVEL=warning`。subagent 不寫 `.env*`，由主 agent 修改（repo-guard 允許 `.env.example`）；若主 agent 也無法寫入，請使用者手動貼上（建議）
B. 另建 `.env.production.example`（repo-guard 會擋 `.env.*`，使用者的全域 gitignore 也可能排除）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q8. [Ops] 佇列、排程、可寫目錄

A. 不需要 queue worker 與 cron：沒有任何 queued job 或排程；`QUEUE_CONNECTION` 可維持 `database` 或改 `sync`。文件寫明：web root 指向 `public/`；`storage/` 與 `bootstrap/cache/` 需可寫；session 的過期資料由 database driver 的 lottery 清除；健康檢查用內建的 `/up`（建議）
B. 加一個每日排程清理過期 session 與 cache
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q9. [Developer] 設定快取（`php artisan optimize`）的可行性要不要測

A. 要。測試在子行程執行 `php artisan optimize`，並用 `APP_CONFIG_CACHE`、`APP_ROUTES_CACHE`、`APP_EVENTS_CACHE`、`VIEW_COMPILED_PATH` 把快取寫到暫存目錄（不動 `bootstrap/cache/`，不影響其他測試）；再確認快取後檢查指令讀到的是快取的設定。另以原始碼掃描確認 `config/` 以外沒有呼叫 `env()`（Laravel 文件：快取後 `.env` 不再載入）（建議）
B. 只在文件提醒
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q10. [QA] MySQL 上要額外驗證什麼

A. 一個在目前資料庫連線上執行的測試（main job 是 SQLite，`mysql` job 是 MySQL）：以正式環境的 driver（`SESSION_DRIVER=database`、`CACHE_STORE=database`）跑完一輪儀式到分享，確認 `sessions`、`cache`、`readings` 都有資料；加上姓名的 property-based test：任意 1–40 個字元（含中文、emoji 等 4 位元組字元）的姓名存進 `readings` 再讀出完全相同（SQLite 不檢查 `varchar` 長度，MySQL 會，這個 PBT 只在 MySQL 有意義）（建議）
B. 只靠現有測試在 MySQL 跑過
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## 不在本 spec

- 選定平台、網域、TLS 憑證、web server 設定檔、部署 workflow、備份策略：使用者在自己的機器上處理（D-22）。
- README 改寫（目前是 Laravel 預設內容）：不在本 spec；文件完成後可由主 agent 決定是否在 README 加連結。
- 零停機部署、多台伺服器（file cache 與 session 在多台時不共享；文件只提醒）。
