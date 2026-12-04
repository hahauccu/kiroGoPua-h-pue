---
inclusion: always
---

# 技術

> 只記錄已確認的決定。前端框架、資料庫、部署平台、property-based test 套件待 scope intent 決定。

## 已確認

- **框架**：Laravel 12
- **PHP**：本機為 8.3.4（Laravel 12 需要 8.2 以上）。可用 extension：pdo_sqlite、pdo_mysql、pdo_pgsql、intl、mbstring、gmp、bcmath。
- **Node**：本機 v20.19.6，npm 11.8.0。
- **測試**：Pest，包含 property-based test。
- **RNG**：只在伺服器端，使用 CSPRNG（`random_int()` 或 `Random\Randomizer` + `Random\Engine\Secure`）。
- **LLM**：只在 build time 使用，runtime 不呼叫付費 LLM。
- **Laravel 文件**：使用 Laravel Boost MCP，在 `project-bootstrap` intent 安裝。

## 已知環境問題

- 本機執行 `composer --version` 時沒有回應，`project-bootstrap` 開始前要先排除。
