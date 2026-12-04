# Implementation Plan：kiro-automation

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-kiro-automation/construction/kiro-automation/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/kiro-automation/requirements.md`

- [x] 1. 共用函式庫與日誌
  - `.kiro/hooks/bin/lib.php`：讀 STDIN 事件、取得路徑、轉相對路徑、寫一行日誌、計時；`KIRO_REPO_ROOT`、`KIRO_USAGE_LOG`
  - 建立 `.kiro/logs/usage.jsonl`（空檔）
  - _Requirements: KIRO-REQ-007, KIRO-REQ-021, KIRO-REQ-023, KIRO-REQ-024, KIRO-REQ-026_
- [x] 2. H2 repo-guard
  - `repo-guard.php`、`repo-guard.json`（PreToolUse、matcher `write`）與 Pest 測試
  - _Requirements: KIRO-REQ-013, KIRO-REQ-014, KIRO-REQ-015_
- [x] 3. H1 php-quality
  - `php-quality.php`、`php-quality.json`（PostFileSave、matcher 限定五個目錄的 `.php`）與 Pest 測試
  - _Requirements: KIRO-REQ-009, KIRO-REQ-010, KIRO-REQ-011, KIRO-REQ-012_
- [x] 4. H3 spec-test-skeleton
  - `spec-test-skeleton.php`、`spec-test-skeleton.json` 與 Pest 測試
  - _Requirements: KIRO-REQ-016, KIRO-REQ-017, KIRO-REQ-018, KIRO-REQ-019_
- [x] 5. H4 migration-reminder
  - `migration-reminder.json`（PostFileCreate、agent 動作）與 Pest 測試
  - _Requirements: KIRO-REQ-020_
- [x] 6. H5 使用日誌與報表
  - `usage-log.php`（模式：tool、stop、task；task 模式跑 `composer lint` 與 `composer test`）、`usage-log.json`、`usage-report.php` 與 Pest 測試
  - _Requirements: KIRO-REQ-021, KIRO-REQ-022, KIRO-REQ-025_
- [x] 7. 定義檔驗證測試
  - 所有 `.kiro/hooks/*.json` 的格式、名稱唯一、trigger、腳本存在；所有腳本的容錯測試
  - _Requirements: KIRO-REQ-006, KIRO-REQ-007, KIRO-REQ-008_
- [x] 8. Steering
  - 新增 ritual-rules.md、laravel-conventions.md、poem-format.md（含「永遠不要」）；structure.md 改 `manual`；project-rules.md 加入 spec task 執行方式；Pest 測試
  - _Requirements: KIRO-REQ-001, KIRO-REQ-002, KIRO-REQ-003, KIRO-REQ-004, KIRO-REQ-005, KIRO-REQ-027_
- [x] 9. 全部檢查
  - `composer lint`、`composer analyse`、`composer test`、`npm run build` 全部通過
  - _Requirements: 全部_
