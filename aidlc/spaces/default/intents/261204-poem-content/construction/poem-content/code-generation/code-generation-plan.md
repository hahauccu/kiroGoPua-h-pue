# Code Generation Plan：poem-content

## 做法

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

## 步驟

- [ ] 1. PoemValidator 加入 draft、variants、"God" 檢查；PoemFile 讀寫
  - _Requirements: CONT-REQ-004, CONT-REQ-005, CONT-REQ-009_
- [ ] 2. poems:import-lines，匯入使用者提供的 60 首
  - _Requirements: CONT-REQ-001, CONT-REQ-002, CONT-REQ-003_
- [ ] 3. poems:translation-queue、poems:merge-translations
  - _Requirements: CONT-REQ-006, CONT-REQ-007, CONT-REQ-008_
- [ ] 4. H7 poem-translate hook 與 runtime 無 LLM 的檢查
  - _Requirements: CONT-REQ-010, CONT-REQ-011, CONT-REQ-012_
- [ ] 5. 測試與全部檢查
  - _Requirements: 全部_
- [ ] 6. 由 H7 驅動翻譯 60 首（6 批）
  - _Requirements: CONT-REQ-007, CONT-REQ-010, CONT-REQ-011_
