# Test Results：deployment

本 spec 新增 25 個測試（`tests/Unit/Deployment` 4 個、`tests/Feature/Deployment` 21 個，含 dataset 展開），在 SQLite 與 MySQL 8.4 上全部通過。`tests/Feature/Bootstrap`（含 BOOT-REQ-020、BOOT-REQ-021）在 SQLite 上 24 個全部通過。`composer analyse`（Larastan level 6）沒有錯誤；本 spec 的檔案通過 `pint --test`。

## 執行紀錄

| 範圍 | 資料庫 | 結果 |
|---|---|---|
| `tests/Feature/Deployment`、`tests/Unit/Deployment`、`tests/Feature/Bootstrap` | SQLite（`:memory:`） | 49 passed（3,306 assertions） |
| `tests/Feature/Deployment`、`tests/Unit/Deployment`、`tests/Feature/Share`、`tests/Feature/I18n`、`tests/Feature/Ritual` | MySQL 8.4（本機 docker 容器，`127.0.0.1:33061`，空 root 密碼） | 86 passed（4,439 assertions） |
| 整套 `./vendor/bin/pest`，`memory_limit=256M` | SQLite | 378 passed、4 failed、49 todos |
| 整套 `./vendor/bin/pest`，`memory_limit=2G` | MySQL 8.4 | 377 passed、5 failed、49 todos |
| CI `mysql` job 的三個 migration 指令（`migrate`、`migrate:rollback`、`migrate`） | MySQL 8.4（另建的空資料庫） | 三個都成功，4 個 migration 各執行 up、down、up |

整套的失敗都不在本 spec：4 個是 `TOSS-REQ-010`、`CAB-REQ-013`（block-toss、slip-cabinet 正在開發，`window.__oracle` 尚未接上 entry），兩種資料庫都一樣；MySQL 多出的 1 個是 `BOOT-REQ-006`，它檢查執行時的預設連線是 SQLite，在 MySQL 上一定失敗（見「待處理」）。

整套在預設的 `memory_limit=128M` 下，SQLite 與 MySQL 都在 `tests/Feature/Ritual` 開頭因記憶體不足中止。用 `--exclude-filter=DEPL-REQ` 排除本 spec 的測試後，同一處仍然中止，所以不是本 spec 的測試造成的。本 spec 的 25 個測試在 `memory_limit=64M` 下可以全部通過。

## 需求對照

| 需求 | 測試 | 結果 |
|---|---|---|
| DEPL-REQ-001 | `DeploymentFilesTest`：`docs/deployment.md` 依序出現伺服器需求（PHP 8.2、14 個 extension、MySQL 8.4、Node 20）、建置三個指令、首次設定、每次更新三個指令、環境變數、`public/`、`storage/` 與 `bootstrap/cache/`、不需要 queue worker 與 cron | 通過 |
| DEPL-REQ-002 | 環境變數段落不含付費 API 金鑰名稱；檢查項目表的 key 與 `ProductionChecks::KEYS` 完全相同（同樣 15 個、同樣順序） | 通過 |
| DEPL-REQ-003 | 三個檔案（dataset）：IP 只有 `127.0.0.1`；網址與 email 主機只有 `localhost`、`example.com`、`laravel.com`；`*PASSWORD` 的值為空或 `null`（`MYSQL_ALLOW_EMPTY_PASSWORD` 除外）；沒有主機平台名稱或私鑰 | 通過 |
| DEPL-REQ-004 | 一般與 `--json` 輸出都是 15 個 key、固定順序、兩者狀態相同；測試環境 exit 1；只有 warn 時 exit 0；只有一項 fail 時 exit 1 | 通過 |
| DEPL-REQ-005 | PBT 500 組：每個事實從好值與壞值中挑，評估器與測試內獨立的規則表逐項相同，`passes()` 與「有 fail」一致；另有全部 pass、沒有 warn 的例子 | 通過 |
| DEPL-REQ-006 | PBT 25 組：24–64 字元的隨機 `APP_KEY`（一半加 `base64:`）、資料庫帳號、密碼、主機設進 config 並設成預設連線，一般與 `--json` 輸出都不含任一值；`db.connection` 為 fail（PDO 的錯誤訊息含主機，沒有印出）。Unit 另確認訊息只會帶出缺少的 extension 名稱 | 通過 |
| DEPL-REQ-007 | 設成文件的正式環境值、假的 `build/manifest.json`、`services` 全清空：MySQL 上 15 項全部 pass、exit 0；SQLite 上只有 `db.driver` fail | 兩種資料庫都通過 |
| DEPL-REQ-008 | `mysql` job 有 `image: mysql:8.4`、`MYSQL_ALLOW_EMPTY_PASSWORD`、`DB_CONNECTION: mysql`，四個指令依序出現；整份 workflow 沒有 `secrets.`、`deploy`、非空的 `DB_PASSWORD` | 通過 |
| DEPL-REQ-009 | `migrate:reset` 後 9 個資料表都不在、`migrations` 為 0 筆，`migrate` 後全部回來、`migrate:status` 沒有 Pending；整套在 MySQL 上的結果見上表 | 兩種資料庫都通過 |
| DEPL-REQ-010 | session 與 cache 都改成 `database` 並重建 rate limiter：開始、抽籤、擲筊到聖筊、取籤詩、分享、看分享頁都成功；`sessions`、`cache` 有資料，`readings` 1 筆 | 兩種資料庫都通過 |
| DEPL-REQ-011 | PBT 30 組：1–40 個 code point 的姓名（ASCII、CJK U+4E00–U+9FA5、emoji U+1F300–U+1F5FF，中間可有空白），Eloquent 與 Query Builder 讀回完全相同，分享頁 `assertSee` | 兩種資料庫都通過（MySQL `utf8mb4`） |
| DEPL-REQ-012 | 出廠設定：未設定或空字串時 `trustedproxy.proxies` 為 null。PBT 10 組：連線來源 `10.20.30.40`、不信任代理，30 個請求帶隨機偽造的 `X-Forwarded-For`（IPv4、IPv6、串列、亂碼）都 200，第 31 個 429。PBT 10 組：信任 `10.20.30.40`，31 個不同訪客都 200，同一訪客第 31 個 429 | 通過 |
| DEPL-REQ-013 | `APP_URL=https://example.com`：分享 API 回傳的連結、`route()`、`Vite::asset()` 都是 `https://`，以 http 請求分享頁時頁面上的資源網址也是 `https://`；`http://localhost` 時維持 `http://` | 通過 |
| DEPL-REQ-014 | `app/`、`bootstrap/`、`routes/`、`database/`、`resources/views/` 沒有 `env(` 呼叫（並以正反例確認規則本身）。子行程在暫存路徑執行 `php artisan optimize` 成功；之後把 `APP_ENV`、`APP_DEBUG`、`APP_URL`、`SESSION_SECURE_COOKIE` 改成壞值再跑 `app:check-production --json`，這 4 項與 `proxy.trusted` 仍是 pass；刪掉快取後 `app.env` 變成 fail；`bootstrap/cache` 的檔案清單前後相同 | 通過 |
| DEPL-REQ-015 | `.env.example` 仍有 `DB_CONNECTION=sqlite`、`APP_KEY=`、`APP_ENV=local`，並有 12 行註解的正式環境值，`# DB_PASSWORD=` 留空 | 通過 |

## 刻意植入錯誤的檢查

- 把 `ProductionChecks::UNSAFE_SESSION_DRIVERS` 改成只有 `array`（cookie session 不再 fail）：DEPL-REQ-005 的 PBT 在第 5 組失敗（seed 5999805892527264097，輸入的 `sessionDriver` 是 `cookie`）。已用備份還原，`cmp` 相同。
- 把 `config/trustedproxy.php` 的預設改成 `'*'`（信任所有代理）：第一次植入時測試沒有失敗，因為 DEPL-REQ-012 的 PBT 自己把 config 設成 null，沒有測到出廠設定。改成讀 `config/trustedproxy.php` 本身的值並加一個出廠設定測試後再植入一次：出廠設定測試失敗（`'*'` 不是 null），不信任代理的 PBT 在第 1 組失敗（seed 6250027536130118912，第 31 個請求回 200 而不是 429）。已用備份還原，`cmp` 相同。
- 讓 `app:check-production` 的一般輸出多印一行資料庫主機：DEPL-REQ-006 的 PBT 在第 1 組失敗（seed 5028818905935860615）。這次的備份與植入在同一批平行執行，備份已含植入的那一行，所以改用檔案工具手動刪掉該行，再讀檔確認與原本內容相同。

## 開發中遇到的問題

- DEPL-REQ-006 的第一版把 `database.default` 改成 `mysql` 並指向隨機主機，結果 `RefreshDatabase` 在 teardown 對預設連線 rollback 時連線失敗，下一個測試又遇到 "There is already an active transaction"。改用另一個連線名稱 `depl_probe`，並在 `finally` 把預設連線改回來。
- 驗證 CI 的 migration 指令時在 agent 的 shell 用了 `export DB_*`，而這個 shell 會保留變數，之後幾次以為是 SQLite 的執行其實連到 MySQL。發現後 `unset`，上表的 SQLite 結果都是 unset 之後重跑的。

## 觀察到、但不屬於本 spec 的事

- `storage/logs/laravel.log` 有 949 MB、58,567 筆 `testing.ERROR`，幾乎全是 `InvalidRitualAction`（409）連同 stack trace。正式環境的 `LOG_LEVEL=warning` 仍會記錄 error 等級，所以每一個 409 都會寫一筆 stack trace。

## Hook 與 MCP

- Laravel Boost MCP `search-docs` 查了 trusted proxies（Laravel 12 在 `bootstrap/app.php` 用 `trustProxies(at:)`）、Server Requirements 的 extension 清單、HTTPS 網址。讀 `Illuminate\Http\Middleware\TrustProxies` 原始碼確認：沒有呼叫 `trustProxies(at:)` 時，middleware 讀 `config('trustedproxy.proxies')`。所以選擇新增 `config/trustedproxy.php`，不修改 `bootstrap/app.php`：在 `bootstrap/app.php` 寫 `env('TRUSTED_PROXIES')` 會違反 DEPL-REQ-014，`php artisan optimize` 之後也讀不到。
- 修改 `.env.example` 時 repo-guard hook 沒有擋（它只擋 `.env` 與其他 `.env.*`）。
- spec-test-skeleton hook 產生的 `tests/Feature/Pending/DeploymentPendingTest.php` 還在；15 條需求現在都有測試提到完整 ID，下次存 requirements.md 時 hook 應會刪除它（本 subagent 沒有觸發）。

## 主 agent 整合後

依本 spec 報告的三個問題，主 agent 修改了共用檔：

- `tests/Feature/Bootstrap/SkeletonTest.php`：BOOT-REQ-006 改為檢查 `phpunit.xml` 的 SQLite in-memory 設定；`mysql` CI job 以環境變數改用 MySQL 時不再失敗。
- `phpunit.xml`：`memory_limit` 設為 512M（整套在 128M 下會在 `tests/Feature/Ritual` 中止）。
- `bootstrap/app.php`：`dontReport([InvalidRitualAction::class, PoemNotAvailable::class])`，409／404 不再寫進錯誤 log（本機 `storage/logs/laravel.log` 已累積約 1 GB）；新增 HTTP-REQ-007 測試確認。

整套（SQLite）383 passed（747,983 assertions），`composer lint`、`composer analyse`、`npm run build` 通過。`mysql` CI job 的結果見 push 後的 CI 紀錄。
