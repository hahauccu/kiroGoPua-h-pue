# Implementation Plan：poem-mcp-server

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-poem-mcp-server/construction/poem-mcp-server/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/poem-mcp-server/requirements.md`

- [ ] 1. 安裝與註冊：`composer require --dev laravel/mcp:^1.3`、`routes/ai.php`、`PoemServer`
  - _Requirements: MCP-REQ-001, MCP-REQ-002_
- [ ] 2. 查詢 tool：`GetPoemByNumber`、`GetPoemByGanzhi`、`PoemPayload`（輸入驗證、套組、錯誤訊息）
  - _Requirements: MCP-REQ-004, MCP-REQ-005, MCP-REQ-006, MCP-REQ-007, MCP-REQ-008_
- [ ] 3. 檢查 tool：`ValidatePoems`、`ListUnreviewedPoems`
  - _Requirements: MCP-REQ-008, MCP-REQ-009, MCP-REQ-010_
- [ ] 4. 測試（範例、PBT、arch、stdio 整合）與刻意植入錯誤
  - _Requirements: MCP-REQ-001, MCP-REQ-002, MCP-REQ-004, MCP-REQ-005, MCP-REQ-006, MCP-REQ-007, MCP-REQ-008, MCP-REQ-009, MCP-REQ-010, MCP-REQ-011_
- [ ] 5. README 設定說明；請使用者把 `oracle-poems` 加進 `.kiro/settings/mcp.json`，由 Kiro 實際呼叫四個 tool 各一次並記錄
  - _Requirements: MCP-REQ-003, MCP-REQ-001_
