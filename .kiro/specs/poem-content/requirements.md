# Requirements Document：poem-content

> AI-DLC intent：`aidlc/spaces/default/intents/261204-poem-content/`（正本：`inception/requirements-analysis/requirements.md`，與本檔內容相同）
> 決定來源：`requirements-analysis-questions.md`（Q1–Q4）
> 測試：`tests/Feature/Poems/PoemContentTest.php`、`tests/Unit/Poems/NoRuntimeLlmTest.php`、`tests/Unit/Poems/PoemValidatorTest.php`（測試名稱以完整需求 ID 開頭）

## Introduction

匯入使用者提供的 60 首原詩，並由 hook 驅動 agent 在開發時產生英譯與中英解籤。出處與吉凶等級由使用者提供後才能發布。runtime 不呼叫任何 LLM。

## Glossary

- **草稿**（`draft`）：有原詩；翻譯、解籤、等級、出處可以還沒填；使用者看不到。
- **翻譯批次檔**：`resources/poems/translations/<set>-<from>-<to>.json`，agent 產生的一批翻譯。
- **翻譯佇列**：有原詩但缺翻譯或解籤的籤詩。

## Requirements

### Requirement 1：匯入原詩

#### Acceptance Criteria

1. `CONT-REQ-001` WHEN 開發者執行 `php artisan poems:import-lines <file>`, THE 指令 SHALL 把每首的四句原詩與異文寫入籤詩檔，並把待完成的籤詩改為草稿。
2. `CONT-REQ-002` IF 匯入檔中任何一首的籤號、干支或詩句格式不符, THEN THE 指令 SHALL 列出錯誤並且不修改籤詩檔。
3. `CONT-REQ-003` THE 匯入 SHALL NOT 改動已發布籤詩的原詩。

### Requirement 2：草稿狀態

#### Acceptance Criteria

1. `CONT-REQ-004` THE 草稿籤詩 SHALL 有合格的四句原詩；異文、等級、英譯、解籤、出處可以是 `null`，但有值時必須符合已發布籤詩的格式；`reviewed` 必須是 `false`。
2. `CONT-REQ-005` THE 目錄 SHALL 把草稿視為未發布。

### Requirement 3：翻譯佇列與合併

#### Acceptance Criteria

1. `CONT-REQ-006` WHEN 開發者執行 `php artisan poems:translation-queue`, THE 指令 SHALL 依籤號順序輸出缺翻譯或解籤的籤詩（籤號、干支、原詩），預設最多 10 首，以 JSON 呈現。
2. `CONT-REQ-007` WHEN 開發者執行 `php artisan poems:merge-translations <file>`, THE 指令 SHALL 把批次檔中每首的四句英譯與中英解籤寫入籤詩檔，並把 `reviewed` 設為 `false`。
3. `CONT-REQ-008` IF 批次檔格式不符、籤號沒有原詩、或寫入後籤詩檔無法通過驗證, THEN THE 合併 SHALL 列出錯誤並且不修改籤詩檔。
4. `CONT-REQ-009` THE 英文解籤 SHALL NOT 用單數 "God" 當神明的稱呼（與 ritual-rules 一致，用 "the gods"）。

### Requirement 4：H7 poem-translate hook

#### Acceptance Criteria

1. `CONT-REQ-010` WHEN agent 儲存翻譯批次檔, THE H7 hook SHALL 以 agent 類動作指示：先合併這一批並修正錯誤，再取下一批佇列；佇列有內容就產生下一個批次檔，佇列為空就停止並回報。
2. `CONT-REQ-011` THE H7 的指示 SHALL 要求：不得改動原詩、不得轉載現有的現代解籤、英譯每首四句、解籤用自己的話說明籤意並給出明確的方向。

### Requirement 6：出處、等級與發布（2026-12-04 追加）

使用者提供的第二版檔案加入出處（gods-birth.com 轉錄的台灣好廟網整理版，與 pdways 逐字校對）與兩套等級：`level_spiritfile`（60 首齊全）與 `level_jianan`（只有 12 首）。採用 60 首齊全的 `level_spiritfile`（D-27）。

#### Acceptance Criteria

1. `CONT-REQ-013` WHEN 匯入檔的項目含 `source` 與 `--grade-field` 指定的等級欄位, THE `poems:import-lines` SHALL 一併寫入出處與等級（已發布籤詩也更新出處與等級，但不改原詩）；IF 任何等級不是已知的傳統等級, THEN THE 指令 SHALL 整批不寫入。
2. `CONT-REQ-014` WHEN 開發者執行 `php artisan poems:publish`, THE 指令 SHALL 把等級、英譯、解籤、出處都齊全的草稿改為已發布，維持 `reviewed: false`，並列出仍缺內容的籤號。
3. `CONT-REQ-015` THE 傳統等級 SHALL 包含「大吉」（Great Fortune，吉）；「上上」的英文為 Supreme Fortune。

### Requirement 5：runtime 不呼叫 LLM

#### Acceptance Criteria

1. `CONT-REQ-012` THE `app/` 程式碼 SHALL NOT 使用 HTTP client 或任何 LLM 服務的網址（OpenAI、Anthropic、Google Generative AI、Bedrock）。
