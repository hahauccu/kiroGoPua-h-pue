# Code Generation Plan：project-bootstrap

> AI-DLC intent：`261204-project-bootstrap`，Construction 3.5 Code Generation（Unit：project-bootstrap）
> 鏡像：「做法」一節 → `.kiro/specs/project-bootstrap/design.md`；「步驟」一節 → `.kiro/specs/project-bootstrap/tasks.md`
> 需求：`inception/requirements-analysis/requirements.md`（BOOT-REQ-001–021）

## 做法

### 事實依據（2026-12-04 查詢）

| 項目 | 值 | 來源 |
|---|---|---|
| Laravel 骨架 | `laravel/laravel` v12.12.2：PHP `^8.2`、`laravel/framework ^12.0`、PHPUnit 11、Pint、Vite 7、Tailwind 4 | GitHub laravel/laravel v12.12.2 |
| 骨架 `.gitignore` | 沒有任何規則涉及 `.kiro/` 或 `aidlc/` | 同上 |
| 骨架 `phpunit.xml` | 已設定 `DB_CONNECTION=sqlite`、`DB_DATABASE=:memory:` | 同上 |
| Pest | 4.x 最新 v4.7.8，需要 PHP `^8.3`；`pest-plugin-laravel` 4.1.0 支援 `laravel/framework ^12.52` | Packagist |
| Laravel Boost | v2.11.1，支援 `illuminate/* ^12.41.1` | Packagist |
| Boost MCP 手動註冊 | `command: php`、`args: ["artisan", "boost:mcp"]` | laravel.com/docs/12.x/boost |
| Vite 7 | 需要 Node 20.19 以上；本機 20.19.6 | Vite 文件 |

### 關鍵決定

1. **在暫存目錄建立骨架再搬入**（Q3）：`composer create-project laravel/laravel:^12.0` 建在 `/tmp`，再用 `rsync` 把檔案（含隱藏檔）搬進 repo 根目錄。骨架裡沒有 `.kiro/`、`aidlc/`，所以不會覆蓋；搬完用 `git status` 確認這兩個目錄沒有變動（BOOT-REQ-002）。
2. **PHP 版本落差**：`composer.json` 維持 `php: ^8.2`（BOOT-REQ-001），但 Pest 4 是 dev 相依，需要 8.3。正式環境 `composer install --no-dev` 在 8.2 上仍可安裝；開發與 CI 使用 8.3。在 `tech.md` 記錄這一點。
3. **PHPUnit 換成 Pest**：移除 `phpunit/phpunit`，安裝 `pestphp/pest:^4` 與 `pestphp/pest-plugin-laravel:^4`，骨架的兩個範例測試改寫成 Pest 寫法後刪除舊檔。
4. **Boost 只註冊 MCP**（Q5）：安裝 `laravel/boost`，但不執行 `boost:install`（它會產生其他 agent 的指引檔）；直接寫 `.kiro/settings/mcp.json`。若 `boost:mcp` 必須先執行 `boost:install` 才能運作，會停下來回報，不自行改變決定。
5. **首頁**：新增 `resources/views/home.blade.php`，取代 `welcome.blade.php`；路由 `/` 指向它。測試中用 `withoutVite()`，避免沒有建置檔時失敗。
6. **規則測試**（BOOT-REQ-016、017）：Pest 測試用 `git check-ignore` 檢查 `.kiro/` 底下每個檔案都沒有被忽略、`.env` 有被忽略，並讀 `.env.example` 確認 `APP_KEY` 為空。
7. **CI**（Q8）：`.github/workflows/ci.yml`，PHP 8.3、Node 22，步驟為安裝 → `cp .env.example .env` → `key:generate` → lint → analyse → test → build。沒有部署步驟、不使用 secrets。

### 需求與驗證對照

| 需求 | 驗證方式 |
|---|---|
| BOOT-REQ-001 | Pest：讀 `composer.json`，確認 `php: ^8.2`、`laravel/framework: ^12.*` |
| BOOT-REQ-002 | build-and-test 階段：`git status --porcelain .kiro aidlc` 只出現本 intent 預期新增的檔案（`mcp.json`、spec、AI-DLC 紀錄） |
| BOOT-REQ-003 | Pest：`config('app.name')`、`config('app.locale')`、`config('app.fallback_locale')` |
| BOOT-REQ-004 | Pest：讀 `composer.json` 的 require-dev |
| BOOT-REQ-005 | 執行 `composer test` |
| BOOT-REQ-006 | Pest：測試中 `config('database.default') === 'sqlite'` 且 database 為 `:memory:` |
| BOOT-REQ-007 | 執行 `composer lint`；另以一個格式錯誤的暫存檔確認會以非零結束（手動驗證一次） |
| BOOT-REQ-008 | 執行 `composer analyse` |
| BOOT-REQ-009 | 執行 `npm run build`；Pest：`package.json` 含 `tailwindcss` |
| BOOT-REQ-010 | Pest：`package.json` 不含 `alpinejs`、`three` |
| BOOT-REQ-011 | Pest：讀 `.env.example`，`DB_CONNECTION=sqlite` 且未設定 `DB_DATABASE`（Laravel 預設即 `database/database.sqlite`） |
| BOOT-REQ-012 | 執行 `php artisan migrate --force`（本機 SQLite 檔案） |
| BOOT-REQ-013 | Pest：讀 `composer.json` 的 require-dev |
| BOOT-REQ-014 | Pest：讀 `.kiro/settings/mcp.json` |
| BOOT-REQ-015 | Pest：`AGENTS.md`、`CLAUDE.md`、`.mcp.json`、`boost.json` 都不存在 |
| BOOT-REQ-016、017 | Pest：見決定 6 |
| BOOT-REQ-018、019 | Pest：HTTP 測試 |
| BOOT-REQ-020、021 | Pest：讀 `.github/workflows/ci.yml`，確認四個指令依序出現、沒有 `secrets.`、沒有 deploy 字樣；push 後在 GitHub 上確認（需要你 push） |

## 步驟

- [x] 1. 準備工具
  - `composer self-update` 升到最新 2.x（Q4），確認版本
  - _Requirements: —（環境）_
- [x] 2. 建立 Laravel 12 骨架並搬入 repo
  - 在 `/tmp` 執行 `composer create-project laravel/laravel:^12.0 --no-interaction </dev/null`
  - `rsync` 搬入 repo 根目錄（含隱藏檔，排除 `.git`）
  - 確認 `.kiro/`、`aidlc/` 未被修改
  - _Requirements: BOOT-REQ-001, BOOT-REQ-002, BOOT-REQ-011, BOOT-REQ-012_
- [x] 3. 設定應用程式名稱與語系
  - `.env.example`、`.env`：`APP_NAME="Oracle Sticks"`；確認 `APP_LOCALE`、`APP_FALLBACK_LOCALE` 為 `en`
  - _Requirements: BOOT-REQ-003, BOOT-REQ-017_
- [x] 4. 改用 Pest 4
  - 移除 `phpunit/phpunit`；安裝 `pestphp/pest:^4`、`pestphp/pest-plugin-laravel:^4`；`pest --init`
  - 範例測試改寫為 Pest
  - _Requirements: BOOT-REQ-004, BOOT-REQ-005, BOOT-REQ-006_
- [x] 5. 加入 Larastan 與 composer 指令
  - 安裝 `larastan/larastan`；`phpstan.neon`：level 6、paths `app/`
  - `composer.json` scripts 新增 `lint`（`pint --test`）、`analyse`（`phpstan analyse`）
  - _Requirements: BOOT-REQ-007, BOOT-REQ-008_
- [x] 6. 安裝 Laravel Boost 並註冊 MCP
  - `composer require laravel/boost --dev`
  - 新增 `.kiro/settings/mcp.json`（`laravel-boost`：`php artisan boost:mcp`）
  - 確認 `php artisan boost:mcp` 可啟動；不執行 `boost:install`
  - _Requirements: BOOT-REQ-013, BOOT-REQ-014, BOOT-REQ-015_
- [x] 7. 首頁佔位頁
  - 新增 `resources/views/home.blade.php`（英文標題 Oracle Sticks + 一句介紹），刪除 `welcome.blade.php`，更新 `routes/web.php`
  - _Requirements: BOOT-REQ-018, BOOT-REQ-019_
- [x] 8. 撰寫驗收測試
  - `tests/Feature/Bootstrap/`：骨架設定、相依套件、Boost、版本控制規則、首頁與 `/up`、CI 設定
  - _Requirements: BOOT-REQ-001, 003, 004, 006, 009, 010, 011, 013–021_
- [x] 9. CI workflow
  - 新增 `.github/workflows/ci.yml`
  - _Requirements: BOOT-REQ-020, BOOT-REQ-021_
- [x] 10. 全部檢查
  - `composer lint`、`composer analyse`、`composer test`、`npm run build`、`php artisan migrate --force` 全部通過
  - 記錄結果到 build-and-test 階段
  - _Requirements: 全部_
