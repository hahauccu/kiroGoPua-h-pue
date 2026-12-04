# Implementation Plan：rng-engine

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-rng-engine/construction/rng-engine/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/rng-engine/requirements.md`

- [ ] 1. RandomSource 介面與 SecureRandomSource，容器綁定
  - _Requirements: RNG-REQ-001, RNG-REQ-002, RNG-REQ-004_
- [ ] 2. 測試支援：SeededRandomSource、forAll、composer autoload-dev
  - _Requirements: RNG-REQ-005, RNG-REQ-009_
- [ ] 3. property-based test 與綁定測試
  - _Requirements: RNG-REQ-001, RNG-REQ-002, RNG-REQ-003, RNG-REQ-004, RNG-REQ-005, RNG-REQ-009_
- [ ] 4. arch test 與均勻性檢查
  - _Requirements: RNG-REQ-006, RNG-REQ-007, RNG-REQ-008_
- [ ] 5. 全部檢查（lint、analyse、test、build）
  - _Requirements: 全部_
