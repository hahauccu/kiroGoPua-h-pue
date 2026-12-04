# Design Document：poem-content

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-poem-content/construction/poem-content/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/poem-content/requirements.md`

## Overview

```
app/Domain/Poems/PoemValidator.php     加入 draft 狀態；variants；英文解籤禁止單數 "God"
app/Domain/Poems/PoemFile.php          讀寫籤詩檔（固定 JSON 格式、寫入前先驗證）
app/Console/Commands/
  ImportPoemLines.php                  poems:import-lines <file> {--set=}
  TranslationQueue.php                 poems:translation-queue {--set=} {--limit=10}
  MergeTranslations.php                poems:merge-translations <file> {--set=}
.kiro/hooks/poem-translate.json        H7：PostFileSave on resources/poems/translations/*.json，agent 動作
resources/poems/translations/          翻譯批次檔（保留在 repo）
tests/Unit/Poems/NoRuntimeLlmTest.php  CONT-REQ-012
```

### H7 的流程

1. Kiro（agent）執行 `poems:translation-queue`，依輸出寫第一個批次檔 `liushi-jiazi-001-010.json`。
2. 存檔觸發 H7 → agent 收到指示：`poems:merge-translations` 合併 → 再取佇列 → 寫下一個批次檔。
3. 存檔再觸發 H7 → … → 佇列為空時停止。

每次存檔也會觸發 usage-log；合併後的籤詩檔由 artisan 寫入（shell），不會再觸發 H6。

批次檔格式：

```json
{ "set": "liushi-jiazi", "poems": [
  { "number": 2, "translation": { "en": ["…", "…", "…", "…"] },
    "explanation": { "zh": "…", "en": "…" } } ] }
```
