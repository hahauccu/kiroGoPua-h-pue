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

## 已知環境問題

- Composer 2.6.5 本身正常；在 agent 的 shell 執行時若沒有關閉標準輸入會卡住。一律加 `--no-interaction` 並把標準輸入導向 `/dev/null`（例如 `composer install --no-interaction </dev/null`）。
