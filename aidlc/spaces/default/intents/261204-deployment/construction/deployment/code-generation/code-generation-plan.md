# Code Generation Plan：deployment

## 做法

```
app/Support/Deployment/CheckStatus.php           enum Pass、Warn、Fail（字串值 pass、warn、fail）
app/Support/Deployment/CheckResult.php           readonly：key、status、message（message 只描述規則，不含任何設定值）
app/Support/Deployment/ProductionFacts.php       readonly 事實：env、debug、keyValid、urlHttps、dbDriver、dbReachable、pendingMigrations、
                                                 sessionDriver、sessionSecure、cacheDriver、publishedPoems、manifestExists、missingExtensions、
                                                 logLevel、trustedProxiesSet。只有布林、driver 名稱與數量，沒有任何密鑰或主機
app/Support/Deployment/ProductionFactsCollector.php   從 config、DB、migrator、PoemCatalog、public_path、extension_loaded 收集事實
app/Support/Deployment/ProductionChecks.php      純函式 evaluate(ProductionFacts): list<CheckResult>；KEYS 常數定義固定順序
app/Console/Commands/CheckProduction.php         app:check-production {--json}；有 fail 時 exit 1
config/trustedproxy.php                          'proxies' => env('TRUSTED_PROXIES')（預設 null：不信任任何代理）
app/Providers/AppServiceProvider.php             boot()：URL::forceHttps(str_starts_with((string) config('app.url'), 'https://'))
docs/deployment.md                               英文檢查清單（DEPL-REQ-001 的段落順序；檢查項目表；本機 MySQL 重現指令）
.github/workflows/ci.yml                         新增 mysql job（放在 checks 之後）
.env.example                                     註解形式的正式環境區塊（由主 agent 或使用者修改，見下）
tests/Unit/Deployment/ProductionChecksTest.php
tests/Feature/Deployment/CheckProductionCommandTest.php
tests/Feature/Deployment/DeploymentFilesTest.php
tests/Feature/Deployment/DatabasePortabilityTest.php
tests/Feature/Deployment/ProxyAndHttpsTest.php
tests/Feature/Deployment/ConfigCacheTest.php
```

### 檢查項目（固定順序）

| key | fail | warn |
|---|---|---|
| `app.env` | 不是 `production` | |
| `app.debug` | true | |
| `app.key` | 未設定，或 base64 解碼後不符合 `Encrypter::supported()` | |
| `app.url` | 不是 `https://` 開頭 | |
| `db.driver` | 不是 `mysql`、`mariadb` | |
| `db.connection` | `getPdo()` 丟出例外（例外訊息可能含主機，不印出） | |
| `db.migrations` | migration 資料表不存在，或有未執行的 migration | |
| `session.driver` | `array`、`cookie`（cookie session 可重放舊 cookie，繞過 3 次上限） | |
| `session.secure` | `session.secure` 不是 true | |
| `cache.store` | 預設 store 的 driver 是 `array`、`null`（`throttle:ritual` 需要持久計數） | |
| `poems.published` | 預設籤詩集已發布數不是 60 | |
| `assets.manifest` | `public/build/manifest.json` 不存在 | |
| `php.extensions` | 缺少 ctype、curl、dom、fileinfo、filter、hash、mbstring、openssl、pcre、pdo、pdo_mysql、session、tokenizer、xml 任一個（Laravel 12 Server Requirements 加 pdo_mysql；缺少時只列 extension 名稱） | |
| `log.level` | | `debug` |
| `proxy.trusted` | | `trustedproxy.proxies` 未設定（有代理時所有訪客會共用代理 IP 的 30 次／分鐘） |

### 要點

- 評估器只吃 `ProductionFacts`，密鑰從不進入評估器；收集器只把密鑰轉成布林。DEPL-REQ-006 的 PBT 仍以整個指令驗證：隨機產生 24–64 字元的 `APP_KEY`、`DB_USERNAME`、`DB_PASSWORD`、`DB_HOST`（字母數字，避免太短而碰巧出現在輸出），設進 config 後執行一般與 `--json` 輸出，兩者都不得包含任一值。
- DEPL-REQ-005 的 PBT（Unit）：generator 從每個事實的「好值、壞值」集合中挑（例如 env 從 `production`、`local`、`staging`、`testing`、隨機字串；driver 從各種 driver 名稱；數量 0–120），獨立的規則模型以表格寫在測試內；比對 key 順序、每項狀態，以及「有 fail ⇔ exit code 1」的判斷（`ProductionChecks::passes()`）。
- DEPL-REQ-007：在測試中把 config 設成文件的正式環境值，`trustedproxy.proxies` 設 `127.0.0.1`，以 `app()->usePublicPath(<暫存目錄>)` 放一個假的 `build/manifest.json`，`RefreshDatabase` 讓 migration 全部執行；`services.*` 全部清空。目前連線是 MySQL 時所有項目 `pass`、exit 0；是 SQLite 時只有 `db.driver` 為 `fail`，其餘 `pass`。
- DEPL-REQ-008（`DeploymentFilesTest`，與 `CiWorkflowTest` 一樣用字串與正規表示式，不依賴只是間接安裝的 symfony/yaml）：`mysql:` job 區塊存在；含 `image: mysql:8.4`、`MYSQL_ALLOW_EMPTY_PASSWORD`、`DB_CONNECTION: mysql`；四個指令在該區塊內依序出現；整份 workflow 不含 `secrets.`、`/deploy/i`，名稱以 `PASSWORD` 結尾的鍵（`MYSQL_ALLOW_EMPTY_PASSWORD` 除外）值為空。
- ci.yml 的 `mysql` job 草稿（不得出現 deploy 字樣；spec 參照寫 `DEPL-REQ-008`）：

  ```yaml
    mysql:
      # DEPL-REQ-008, DEPL-REQ-009: the same suite on MySQL 8.4. Throwaway container, empty root password, no secrets.
      runs-on: ubuntu-latest
      services:
        mysql:
          image: mysql:8.4
          env:
            MYSQL_ALLOW_EMPTY_PASSWORD: 'yes'
            MYSQL_DATABASE: testing
          ports:
            - 3306:3306
          options: >-
            --health-cmd="mysqladmin ping -h 127.0.0.1"
            --health-interval=5s --health-timeout=5s --health-retries=20
      env:
        DB_CONNECTION: mysql
        DB_HOST: 127.0.0.1
        DB_PORT: 3306
        DB_DATABASE: testing
        DB_USERNAME: root
      steps:
        - uses: actions/checkout@v4
        - uses: shivammathur/setup-php@v2
          with:
            php-version: '8.3'
            extensions: mbstring, intl, pdo_mysql, pdo_sqlite, sqlite3
            coverage: none
            tools: composer:v2
        - uses: actions/setup-node@v4
          with:
            node-version: '22'
            cache: npm
        - name: Install PHP dependencies
          run: composer install --no-interaction --no-progress --prefer-dist
        - name: Install Node dependencies
          run: npm ci
        - name: Prepare environment
          run: |
            cp .env.example .env
            php artisan key:generate --no-interaction
        - name: Migrations up, down, up (MySQL)
          run: |
            php artisan migrate --force
            php artisan migrate:rollback --force
            php artisan migrate --force
        - name: Tests on MySQL (Pest)
          run: composer test
  ```

  job 層的環境變數優先於 `.env`（Dotenv 不覆寫已存在的變數），PHPUnit 的 `<env>`（沒有 `force`）也不覆寫已存在的變數，所以 `phpunit.xml` 的 `DB_CONNECTION=sqlite`、`DB_DATABASE=:memory:` 在這個 job 不生效。第二輪先用本機 `mysql:8.4` 映像確認這一點。
- DEPL-REQ-009：`DatabasePortabilityTest` 在目前連線上執行 `migrate:rollback`（全部）再 `migrate`，確認所有資料表回來；整套在 MySQL 是否通過由 `mysql` job 判定。風險：`ReadingsMigrationTest` 在 `RefreshDatabase` 的 transaction 內做 DDL，MySQL 會隱式 commit；Laravel 的 `rollBack()` 有 `inTransaction()` 防護，預期不會失敗，第二輪在本機 MySQL 驗證，若失敗再提出修正（該檔屬 share-link，由主 agent 決定）。
- DEPL-REQ-010：測試開頭 `config(['session.driver' => 'database', 'cache.default' => 'database'])`，用固定 seed 的 `SeededRandomSource` 走到聖筊（沿用 ShareLinkTest 的做法），每一步檢查狀態碼，最後 `assertDatabaseCount` `sessions`、`cache`、`readings` 都大於 0。
- DEPL-REQ-011 的 PBT：姓名由 ASCII 字母、CJK（U+4E00–U+9FFF）、emoji（U+1F300–U+1F5FF 單一 code point）組成，1–40 個 code point，首尾不放空白；不使用 ZWJ（U+200D）等 `\p{C}` 字元，因為 `ShareReadingRequest` 會刪掉它們（SHARE-REQ-006）。存進 `readings` 後以 `Reading` 讀回比對，並在分享頁 `assertSee($name)`。runs 約 30。
- DEPL-REQ-012 的 PBT：`withServerVariables(['REMOTE_ADDR' => '10.20.30.40'])`（測試專用位址，不是任何真實主機；測試檔不受 DEPL-REQ-003 掃描）。`trustedproxy.proxies` 為 null 時，30 個請求各帶隨機 `X-Forwarded-For`（隨機 IPv4、IPv6、亂碼）都成功，第 31 個回 429；設為 `10.20.30.40` 時，31 個不同訪客位址都成功，同一個訪客位址第 31 個回 429。用最輕的 `GET /ritual`，runs 約 10。
- DEPL-REQ-013：設定 `app.url` 為 `https://example.com` 後重新執行 `AppServiceProvider::boot()`，`route('readings.show', …)` 與 `Vite::asset()` 產生的網址以 `https://` 開頭；`http://localhost` 時維持 `http://`。
- DEPL-REQ-014：掃描 `app/`、`bootstrap/`、`routes/`、`database/`、`resources/views/` 的 PHP 與 Blade，不得出現 `\benv\(`。子行程執行 `php artisan optimize`，以 `APP_CONFIG_CACHE`、`APP_ROUTES_CACHE`、`APP_EVENTS_CACHE`、`VIEW_COMPILED_PATH` 指向 `tempDir()`，環境變數明確設成正式環境值（不依賴開發者的 `.env`）；之後以 `APP_ENV=local` 執行 `app:check-production --json`，`app.env` 仍是 `pass`（讀的是快取）。不碰 `bootstrap/cache/`。
- DEPL-REQ-015 與 `.env.example`：subagent 不寫 `.env*`。repo-guard 實際允許寫 `.env.example`（只擋 `.env` 與其他 `.env.*`），所以主 agent 可以直接修改；若權限仍不允許，請使用者手動貼上。建議把現有的註解 `DB_*` 區塊換成：

  ```dotenv
  # Production values (see docs/deployment.md). Real secrets live only on the server.
  # APP_ENV=production
  # APP_DEBUG=false
  # APP_URL=https://example.com
  # LOG_LEVEL=warning
  # DB_CONNECTION=mysql
  # DB_HOST=127.0.0.1
  # DB_PORT=3306
  # DB_DATABASE=oracle_sticks
  # DB_USERNAME=oracle_sticks
  # DB_PASSWORD=
  # SESSION_SECURE_COOKIE=true
  # TRUSTED_PROXIES=
  ```

  未註解的 `DB_CONNECTION=sqlite`、`APP_KEY=` 不動（BOOT-REQ-011、BOOT-REQ-017）。
- 第二輪的本機驗證：brief 不允許 subagent 跑整套測試，所以本機 MySQL（`docker run --rm -d -p 33084:3306 -e MYSQL_ALLOW_EMPTY_PASSWORD=yes -e MYSQL_DATABASE=testing mysql:8.4`）只跑 `tests/Feature/Deployment`、`tests/Feature/Share`、`tests/Feature/I18n`；整套在 MySQL 由主 agent 或 CI 確認。結束時停掉容器。

## 步驟

- [x] 1. 檢查規則：CheckStatus、CheckResult、ProductionFacts、ProductionChecks 與 Unit PBT
  - _Requirements: DEPL-REQ-005_
- [x] 2. 收集器與 `app:check-production` 指令
  - _Requirements: DEPL-REQ-004, DEPL-REQ-006, DEPL-REQ-007_
- [x] 3. 代理與 HTTPS：`config/trustedproxy.php`、`AppServiceProvider` 的 `forceHttps`
  - _Requirements: DEPL-REQ-012, DEPL-REQ-013_
- [x] 4. 資料庫可攜性測試（正式環境 driver 的一輪儀式、姓名 PBT、migration up/down/up）
  - _Requirements: DEPL-REQ-009, DEPL-REQ-010, DEPL-REQ-011_
- [ ] 5. CI 的 `mysql` job 與本機 MySQL 驗證
  - _Requirements: DEPL-REQ-008, DEPL-REQ-009_
- [x] 6. 設定快取測試與 `env()` 掃描
  - _Requirements: DEPL-REQ-014_
- [x] 7. `docs/deployment.md`、`.env.example`（主 agent 或使用者）與檔案檢查測試
  - _Requirements: DEPL-REQ-001, DEPL-REQ-002, DEPL-REQ-003, DEPL-REQ-015_
- [x] 8. 全部 Deployment 測試、植入錯誤檢查、test-results.md
  - _Requirements: 全部_
