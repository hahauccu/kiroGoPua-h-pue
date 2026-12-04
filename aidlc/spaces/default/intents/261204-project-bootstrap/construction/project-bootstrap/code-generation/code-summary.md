# Code Summary：project-bootstrap

> Unit：project-bootstrap，Construction 3.5 Code Generation
> 計畫：`code-generation-plan.md`（10 / 10 步驟完成）

## 安裝的版本

| 套件 | 版本 |
|---|---|
| Composer（全域） | 2.6.5 → 2.11.3（可用 `composer self-update --rollback` 退回） |
| laravel/framework | 12.75.0（骨架 laravel/laravel ^12.0） |
| pestphp/pest | 4.7.8（帶入 phpunit/phpunit 12.5.33） |
| pestphp/pest-plugin-laravel | 4.1.0 |
| larastan/larastan | 3.15.0（phpstan/phpstan 2.4.0） |
| laravel/boost | 2.11.1（laravel/mcp 1.3.0） |
| vite / tailwindcss | 骨架預設（Vite 7、Tailwind 4） |

## 新增或修改的檔案

| 檔案 | 內容 |
|---|---|
| Laravel 12 骨架全部檔案 | 由 `composer create-project` 產生後以 `rsync --ignore-existing` 搬入 |
| `.env.example` | `APP_NAME="Oracle Sticks"` |
| `.gitignore` | 末尾加入 `!/.kiro/`、`!/.kiro/**`（骨架的 `*.log` 會忽略 `.kiro/` 內的 log） |
| `composer.json` | 移除 phpunit/phpunit；加入 Pest、Larastan、Boost；新增 `lint`、`analyse` 指令 |
| `phpstan.neon` | Larastan、level 6、`app/` |
| `.kiro/settings/mcp.json` | `laravel-boost`：`php artisan boost:mcp`；`autoApprove: ["search-docs"]`（使用者手動建立，見下方） |
| `resources/views/home.blade.php` | 英文佔位頁；刪除 `welcome.blade.php` |
| `routes/web.php` | `Route::view('/', 'home')` |
| `tests/Pest.php` | Feature 綁定 `Tests\TestCase`；`repoPath`、`repoFile`、`repoJson` |
| `tests/Feature/Bootstrap/*.php` | 6 個驗收測試檔，測試名稱以需求 ID 開頭 |
| `tests/Unit/ExampleTest.php` | 改寫為 Pest |
| `.github/workflows/ci.yml` | PHP 8.3、Node 22；lint → analyse → test → build；`permissions: contents: read` |
| `package-lock.json` | `npm install` 產生，供 CI 的 `npm ci` 使用 |

## 偏離計畫之處

| 項目 | 原因 | 處理 |
|---|---|---|
| `.kiro/settings/mcp.json` 由使用者建立 | Kiro 權限規則禁止 agent 寫入 `.kiro/settings/` | 提供內容給使用者；使用者第一次放在根目錄，第二次移到正確位置 |
| `.gitignore` 加入 `.kiro` 重新納入規則 | 骨架的 `*.log` 會忽略 `.kiro/` 內的 log（BOOT-REQ-016 測試抓到） | 加入 negation 規則 |
| `.gitignore`、`.env.example` 以 `git add -f` 加入 | 使用者的全域 gitignore（`~/.gitignore_global`）排除這兩個檔名 | 強制加入；新增 BOOT-REQ-017 測試確認兩者被追蹤 |
| 新增 `package-lock.json` | 骨架沒有，CI 的 `npm ci` 需要 | 納入版本控制 |
| CI 註解改寫 | 註解中的 "secrets." 觸發 BOOT-REQ-021 測試 | 改寫措辭 |
