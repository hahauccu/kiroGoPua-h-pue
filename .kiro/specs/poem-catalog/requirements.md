# Requirements Document：poem-catalog

> AI-DLC intent：`aidlc/spaces/default/intents/261204-poem-catalog/`（正本）
> Kiro spec 鏡像：`.kiro/specs/poem-catalog/requirements.md`
> 依據：D-11、D-12、D-13、poem-format steering、Q1–Q4（Kiro 代為決定）

## Introduction

籤詩資料的格式、載入與驗證。本 spec 不產生詩文內容；內容由 poem-content spec 依使用者指定的來源填入。

## Glossary

- **籤詩檔**：`resources/poems/<set>.json`。
- **已發布**（`published`）：原詩、等級、英譯、中英解籤都齊全。
- **待完成**（`pending`）：只有籤號與干支。

## Requirements

### Requirement 1：資料與載入

#### Acceptance Criteria

1. `POEM-REQ-001` THE 系統 SHALL 從 `resources/poems/<set>.json` 載入籤詩套，第一套為 `liushi-jiazi`（六十甲子籤）。
2. `POEM-REQ-002` WHEN 依籤號查詢, THE 目錄 SHALL 回傳該首的 `Poem`；IF 籤號或籤詩套不存在, THEN THE 目錄 SHALL 丟出例外。
3. `POEM-REQ-003` THE `liushi-jiazi` 籤詩套 SHALL 包含籤號 1–60 各一首，依序排列，且每首的干支等於 `Stick::ganzhi()`。

### Requirement 2：已發布籤詩的格式

#### Acceptance Criteria

1. `POEM-REQ-004` THE 已發布籤詩 SHALL 有四句原詩，每句恰好七個漢字，不含標點與空白。
2. `POEM-REQ-005` THE 已發布籤詩 SHALL 有傳統等級（上上、上吉、上、中吉、中平、中、下、下下之一）與對應英文，並依等級得出判斷：吉（Favorable）、平（Neutral）、凶（Unfavorable）。
3. `POEM-REQ-006` THE 已發布籤詩 SHALL 有四句英譯、繁中解籤、英文解籤，且都不為空。
4. `POEM-REQ-007` THE 已發布籤詩 SHALL 標註原詩來源（`source`）與審稿狀態（`reviewed`）。

### Requirement 3：待完成籤詩

#### Acceptance Criteria

1. `POEM-REQ-008` THE 待完成籤詩 SHALL 只有籤號、干支與狀態，其餘欄位為 `null`。
2. `POEM-REQ-009` WHEN 開發者執行 `php artisan poems:validate`, THE 指令 SHALL 列出所有格式錯誤並在有錯時以非零結束；WHEN 加上 `--complete`, THE 指令 SHALL 在仍有待完成或未審稿的籤詩時也以非零結束。

### Requirement 4：H6 poem-validate hook

#### Acceptance Criteria

1. `POEM-REQ-010` WHEN agent 儲存 `resources/poems/*.json`, THE H6 hook SHALL 執行 `poems:validate`，有錯時以非零結束並把錯誤交給 agent，並在使用日誌記錄 `pass` 或 `fail`。

### Requirement 5：目前的資料

#### Acceptance Criteria

1. `POEM-REQ-011` THE `liushi-jiazi` 的 60 首 SHALL 皆為已發布並附出處與等級（2026-12-04 由 poem-content 完成，D-27）；第一首為「日出便見風雲散／光明清淨照世間／一向前途通大道／萬事清吉保平安」。
