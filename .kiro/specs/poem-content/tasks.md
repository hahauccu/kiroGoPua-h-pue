# Implementation Plan：poem-content

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-poem-content/construction/poem-content/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/poem-content/requirements.md`

- [x] 1. PoemValidator 加入 draft、variants、"God" 檢查；PoemFile 讀寫
  - _Requirements: CONT-REQ-004, CONT-REQ-005, CONT-REQ-009_
- [x] 2. poems:import-lines，匯入使用者提供的 60 首
  - _Requirements: CONT-REQ-001, CONT-REQ-002, CONT-REQ-003_
- [x] 3. poems:translation-queue、poems:merge-translations
  - _Requirements: CONT-REQ-006, CONT-REQ-007, CONT-REQ-008_
- [x] 4. H7 poem-translate hook 與 runtime 無 LLM 的檢查
  - _Requirements: CONT-REQ-010, CONT-REQ-011, CONT-REQ-012_
- [x] 5. 測試與全部檢查
  - _Requirements: 全部_
- [x] 6. 由 H7 驅動翻譯 60 首（6 批）
  - _Requirements: CONT-REQ-007, CONT-REQ-010, CONT-REQ-011_
