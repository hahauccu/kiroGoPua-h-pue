# Implementation Plan：block-toss-animation

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-block-toss-animation/construction/block-toss-animation/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/block-toss-animation/requirements.md`

- [x] 1. tossPlan.js：驗證、組合判定、形狀取樣、計畫與每幀姿勢
  - _Requirements: TOSS-REQ-001, TOSS-REQ-002, TOSS-REQ-003, TOSS-REQ-004, TOSS-REQ-005, TOSS-REQ-006, TOSS-REQ-007_
- [x] 2. moonBlocks.js：網格、show／play／reset／hide／phase、懸浮浮動、減少動態效果
  - _Requirements: TOSS-REQ-001, TOSS-REQ-008, TOSS-REQ-009_
- [x] 3. entry 接上擲筊動畫與 debug handle（主 agent）
  - _Requirements: TOSS-REQ-010_
- [x] 4. 測試（範例與 PBT）、植入錯誤檢查、截圖確認
  - _Requirements: TOSS-REQ-001, TOSS-REQ-002, TOSS-REQ-003, TOSS-REQ-004, TOSS-REQ-005, TOSS-REQ-006, TOSS-REQ-007, TOSS-REQ-008, TOSS-REQ-009, TOSS-REQ-010_
