# Implementation Plan：project-bootstrap

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-project-bootstrap/construction/project-bootstrap/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/project-bootstrap/requirements.md`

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
