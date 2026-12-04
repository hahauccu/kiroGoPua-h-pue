# Implementation Plan：slip-cabinet-animation

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-slip-cabinet-animation/construction/slip-cabinet-animation/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/slip-cabinet-animation/requirements.md`

- [ ] 1. cabinetPlan.js：格位、編號、驗證、時間軸、每幀姿勢、籤詩紙排版、底座範圍
  - _Requirements: CAB-REQ-001, CAB-REQ-003, CAB-REQ-004, CAB-REQ-005, CAB-REQ-006, CAB-REQ-007, CAB-REQ-008, CAB-REQ-009, CAB-REQ-010_
- [ ] 2. views.js 加 cabinet、slip 視角
  - _Requirements: CAB-REQ-006, CAB-REQ-011_
- [ ] 3. slipCabinet.js：櫃子與抽屜網格、抽屜面與籤詩紙貼圖、play／reset／phase
  - _Requirements: CAB-REQ-001, CAB-REQ-002, CAB-REQ-005, CAB-REQ-009, CAB-REQ-012_
- [ ] 4. entry：掛上籤詩櫃，debug 時 `window.__oracle.cabinet`
  - _Requirements: CAB-REQ-013_
- [ ] 5. 測試（範例、窮舉與 PBT）、植入錯誤檢查、截圖確認
  - _Requirements: 全部_
