---
inclusion: manual
---

# Repo 結構

> 用 `#structure` 在對話中叫出。

```
/                          Laravel 12 應用程式
├── app/  routes/  config/  database/  resources/  tests/   Laravel 慣例目錄
├── resources/poems/       籤詩資料（poem-catalog spec 建立）
├── resources/js/scene/     three.js 舞台（scene-foundation spec）；純函式模組由 tests/js/harness.mjs 讓 Pest 測試
├── app/Mcp/, routes/ai.php 開發用 MCP server oracle-poems（poem-mcp-server spec；laravel/mcp 只在 require-dev）
├── docs/deployment.md     與平台無關的正式環境檢查清單（deployment spec）
├── lang/{en,zh_TW}/ui.php 介面文案（i18n spec；兩種語言的 key 與 :placeholder 必須相同）
├── .github/workflows/     CI：lint → analyse → test → build
├── .kiro/
│   ├── steering/          常駐與條件載入的規則
│   ├── specs/<label>/     Kiro spec：requirements.md、design.md、tasks.md（AI-DLC 產出物的鏡像）
│   ├── hooks/             hook 定義（*.json）
│   │   └── bin/           hook 的 PHP 腳本（每個都有 tests/Feature/KiroHooks/ 的測試）
│   ├── logs/usage.jsonl   hook 寫的使用日誌（只有中繼資料）
│   └── settings/mcp.json  Laravel Boost MCP（agent 不能寫，由使用者維護）
└── aidlc/
    └── spaces/default/
        ├── memory/        AI-DLC 專案層規則
        ├── knowledge/     領域研究（擲筊、評分重點）
        └── intents/<YYMMDD>-<label>/   每個 intent 的狀態、稽核、各階段產出物
```

- 應用程式程式碼不放在 `aidlc/` 底下。
- `.kiro/` 與 `aidlc/` 全部進 git；`tests/Feature/Bootstrap/RepositoryRulesTest.php` 與 repo-guard hook 確保 `.kiro/` 不會被忽略。
- `tests/Feature/Pending/` 由 spec-test-skeleton hook 產生，不要手動編輯。
