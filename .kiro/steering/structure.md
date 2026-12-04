---
inclusion: always
---

# Repo 結構

```
/                          Laravel 應用程式根目錄（project-bootstrap 後建立）
├── .kiro/
│   ├── steering/          常駐規則：project-rules、product、tech、structure
│   └── specs/<label>/     Kiro spec：requirements.md、design.md、tasks.md（AI-DLC 產出物的鏡像）
└── aidlc/
    └── spaces/default/
        ├── memory/        AI-DLC 專案層規則（引用 .kiro/steering/project-rules.md）
        ├── knowledge/     領域資料（例如籤詩原文、出處）
        └── intents/
            ├── intents.json            intent 登記表
            └── <YYMMDD>-<label>/       單一 intent 的狀態、稽核紀錄、各階段產出物
```

- 應用程式程式碼放在 repo 根目錄，不放在 `aidlc/` 底下。
- `.kiro/` 和 `aidlc/` 全部進 git。
