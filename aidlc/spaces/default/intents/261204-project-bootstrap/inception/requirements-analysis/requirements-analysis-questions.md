# Requirements Analysis：問題

> Intent：`261204-project-bootstrap`（BOOT）
> 回答方式：在對話中回覆題號和選項，或直接在 `[Answer]:` 後面填寫。標「建議」的是 Kiro 的建議。

## Source Register

| 來源 | 內容 |
|---|---|
| `aidlc/.../261204-oracle-sticks-scope/ideation/scope-definition/intent-backlog.md` | BOOT 的範圍：Laravel、Pest、Pint、Vite、SQLite、Laravel Boost MCP |
| Packagist（2026-12-04 查詢） | 套件最新版本與 PHP 需求（見 audit） |
| laravel.com/docs/12.x/boost | Boost 安裝、MCP 手動註冊（`php artisan boost:mcp`） |

---

## Q1. [Lead] Laravel 主版本

你最初指定 Laravel 12。查詢結果：Laravel 13 已是目前的主版本（v13.45.0，需要 PHP 8.3+，本機符合）；12.x 最新是 v12.75.0。依 Laravel 的支援政策，12 版在 2025 年 2 月發布，現在應只剩安全性修正（實際日期以 laravel.com 公告為準）。

A. Laravel 12（照原本指定；若 hackathon 規則要求 12 就必須選這個）
B. Laravel 13（目前主版本，支援期較長）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）。維持最初指定的 Laravel 12：正式環境 PHP 版本未公開，12 只需 PHP 8.2；評審測試期（至 2027-01-29）仍在安全修正期內。

## Q2. [Developer] Pest 版本

Pest 5 需要 PHP 8.4，本機是 8.3.4。

A. Pest 4（支援 PHP 8.3 與 Laravel 12 / 13）（建議）
B. Pest 5，並先把本機 PHP 升到 8.4
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q3. [Developer] 在非空的 repo 裡建立 Laravel

repo 根目錄已經有 `.kiro/` 和 `aidlc/`，`composer create-project` 不能直接建在非空目錄。

A. 先建在暫存目錄，再把骨架檔案搬進 repo 根目錄；不覆蓋 `.kiro/`、`aidlc/`（建議）
B. 安裝 Laravel installer（`laravel new`），再用同樣的搬移方式
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q4. [Developer] Composer 升級

本機 Composer 是 2.6.5（2023 年），最新是 2.11.3。

A. 執行 `composer self-update` 升到最新 2.x；之後可用 `composer self-update --rollback` 退回（建議）
B. 維持 2.6.5
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q5. [Developer] Laravel Boost 的檔案

Boost 官方文件列出的 agent 沒有 Kiro，所以 MCP 要手動註冊在 `.kiro/settings/mcp.json`（`php artisan boost:mcp`）。Boost 也能產生 `AGENTS.md` 指引；Kiro 會自動把根目錄的 `AGENTS.md` 放進每次對話。

A. 只註冊 MCP，不產生 `AGENTS.md`；Laravel 慣例寫在 kiro-automation 的 laravel-conventions steering，需要時用 Boost 的 Search Docs 查（建議，避免每次對話都載入大量指引）
B. 註冊 MCP，並產生 `AGENTS.md` 且 commit
C. 註冊 MCP，產生 `AGENTS.md` 但 gitignore（Boost 文件的建議做法）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q6. [Developer] 前端預設工具

Laravel 骨架預設帶 Vite 和 Tailwind CSS。

A. 保留 Vite 與 Tailwind；Alpine.js、three.js 留到 scene-foundation（spec 13）再加（建議，讓每個 spec 只做一件事）
B. 保留 Vite，移除 Tailwind（之後用自訂 CSS，像原型一樣）
C. 現在就一起裝 Alpine.js 和 three.js
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q7. [Developer] 靜態分析

A. 加 Larastan（PHPStan），level 6，納入 `composer` 指令（建議，之後 hook 可以自動跑）
B. 不加，只用 Pint
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q8. [Lead] 持續整合（CI）

repo 是公開的，GitHub Actions 對公開 repo 免費。

A. 加 GitHub Actions：push 和 PR 時跑 Pint 檢查、Larastan、Pest、`npm run build`（建議，證明測試真的在跑；不含任何部署）
B. 不加
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q9. [Product] bootstrap 完成時的首頁

A. 換成極簡的 Oracle Sticks 佔位頁（英文標題 + 一句介紹），保留 Laravel 內建的 `/up` 健康檢查（建議）
B. 保留 Laravel 預設歡迎頁
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q10. [Developer] 本機與測試資料庫

A. 本機用 `database/database.sqlite`（Laravel 預設，已被骨架的 `.gitignore` 排除）；Pest 測試用 SQLite in-memory（建議）
B. 測試也用檔案型 SQLite
X. Other (please specify)

[Answer]: A（Kiro 代為決定）
