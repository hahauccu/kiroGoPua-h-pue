# Implementation Plan：deployment

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-deployment/construction/deployment/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/deployment/requirements.md`

- [ ] 1. 檢查規則：CheckStatus、CheckResult、ProductionFacts、ProductionChecks 與 Unit PBT
  - _Requirements: DEPL-REQ-005_
- [ ] 2. 收集器與 `app:check-production` 指令
  - _Requirements: DEPL-REQ-004, DEPL-REQ-006, DEPL-REQ-007_
- [ ] 3. 代理與 HTTPS：`config/trustedproxy.php`、`AppServiceProvider` 的 `forceHttps`
  - _Requirements: DEPL-REQ-012, DEPL-REQ-013_
- [ ] 4. 資料庫可攜性測試（正式環境 driver 的一輪儀式、姓名 PBT、migration up/down/up）
  - _Requirements: DEPL-REQ-009, DEPL-REQ-010, DEPL-REQ-011_
- [ ] 5. CI 的 `mysql` job 與本機 MySQL 驗證
  - _Requirements: DEPL-REQ-008, DEPL-REQ-009_
- [ ] 6. 設定快取測試與 `env()` 掃描
  - _Requirements: DEPL-REQ-014_
- [ ] 7. `docs/deployment.md`、`.env.example`（主 agent 或使用者）與檔案檢查測試
  - _Requirements: DEPL-REQ-001, DEPL-REQ-002, DEPL-REQ-003, DEPL-REQ-015_
- [ ] 8. 全部 Deployment 測試、植入錯誤檢查、test-results.md
  - _Requirements: 全部_
