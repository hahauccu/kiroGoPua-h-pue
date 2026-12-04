---
inclusion: always
---

# Oracle Sticks 合作規則

本檔是本專案合作規則的唯一來源。其他檔案（例如 `aidlc/spaces/default/memory/project.md`）只引用本檔，不重複定義。

## 溝通

- 與使用者討論一律使用繁體中文。
- 程式碼、識別字、commit message 使用英文。
- 每份 spec 只涵蓋一個機制（mechanic）。產生 spec 之前，必須先問使用者問題並取得回答。

## 需求格式（EARS）

- 需求使用 EARS 句型，關鍵字保持英文大寫：`WHEN`、`WHILE`、`IF … THEN`、`WHERE`、`THE <系統> SHALL`。
- 每條需求有穩定 ID，格式 `<INTENT-CODE>-REQ-<NNN>`，例如 `BOOT-REQ-001`。AI-DLC 產出物和 Kiro spec 使用同一組 ID。
- 關鍵字用英文，內文用繁體中文，例如：`WHEN 使用者點擊筊杯, THE 系統 SHALL 由伺服器產生兩片筊的落地結果`。

## 公開 repo

- 這個 repo 是公開的。永遠不要把密鑰、`.env`、主機位址、部署平台帳號、資料庫連線資訊寫進 repo 或 commit message。
- 部署細節由使用者在自己的機器上處理；repo 只放與平台無關的部署準備（`.env.example`、建置指令、檢查清單）。

## 不可違反的技術約束

- **Runtime 不依賴付費 LLM。** 評審免費測試期間，核心功能必須在沒有任何付費 API 金鑰的情況下完整運作。AI 只用在 build time（例如產生靜態內容），產物以檔案或資料庫 seed 形式進 repo。
- **RNG 只在伺服器端。** 抽籤、擲筊結果只能由伺服器用 CSPRNG（PHP `random_int()` / `Random\Randomizer` 搭配 `Random\Engine\Secure`）產生。不接受、不採信 client 傳來的結果、seed 或機率。
- **`.kiro/` 放在 repo 根目錄，任何 `.gitignore` 都不得排除 `.kiro/` 或其中任何檔案。**
- **測試使用 Pest**，包含 property-based test。涉及 RNG 或機率的規則必須有 property-based test。
- **Laravel 文件以 Laravel Boost MCP 為準。** Boost 安裝前，以 laravel.com/docs/12.x 官方文件為準，不憑記憶。

## AI-DLC 流程（手動執行，不安裝 aidlc 執行檔）

本專案依 [awslabs/aidlc-workflows](https://github.com/awslabs/aidlc-workflows) 的方法論手動建立資料夾和檔案，不安裝 `aidlc` CLI，不使用它的 hooks 或 engine。

### 目錄

- 每個工作單位是一個 intent：`aidlc/spaces/default/intents/<YYMMDD>-<label>/`，`<YYMMDD>` 用 UTC 日期。
- 每個 intent 在 `aidlc/spaces/default/intents/intents.json` 登記一筆：`{uuid, slug, dirName, scope, repos, status}`，uuid 用 UUIDv7。
- intent 目錄內：
  - `aidlc-state.md`：階段進度，使用六態勾選框 `[ ]` `[-]` `[?]` `[R]` `[x]` `[S]`。
  - `project-description.json`：使用者對該 intent 的第一則需求原文（JSON 字串）。
  - `audit/<host>-<clone>.md`：稽核紀錄，每個事件一個區塊（`## 標題`、`**Timestamp**`、`**Event**`、`**Stage**`、`**Details**`），以 `---` 分隔，只新增不改寫。
  - 各階段資料夾，例如 `inception/requirements-analysis/`。
- 不使用 engine，所以不建立 `.aidlc-engine/`、`runtime-graph.json`、`active-space`、`active-intent`。因此不需要任何 `.gitignore` 規則。

### 每個階段的步驟

1. 在 `aidlc-state.md` 把階段標成 `[-]`，audit 記 `STAGE_STARTED`。
2. 建立 `<stage>-questions.md`：每題 `## Q<n>. [角色] 問題`，選項 A–E，最後一定有 `X. Other (please specify)`，下方留 `[Answer]:`。
3. 等使用者回答（在對話中或直接編輯檔案）。把回答寫回 `[Answer]:`，audit 記 `QUESTION_ANSWERED`。
4. 產生該階段的產出物，階段標成 `[?]`，audit 記 `STAGE_AWAITING_APPROVAL`。
5. 使用者核准後標成 `[x]`，audit 記 `GATE_APPROVED` 和 `STAGE_COMPLETED`。要求修改則標成 `[R]`，修改後回到 `[?]`。

未經使用者核准，不得進入下一個階段。

### 加速模式（2026-12-04 起，D-26）

使用者指示「直接開始，一路做到完」。自 rng-engine 起：

- 每個 spec 仍建立問題檔，但由 Kiro 依建議作答，標註「Kiro 代為決定（使用者授權一路做完）」；使用者可隨時推翻。
- 各階段核准視為已預先授權；spec 檔案仍在程式之前 commit。
- 路線一律為精簡路線：requirements-analysis → code-generation（計畫 = design.md + tasks.md）→ build-and-test。
- task 在對話中執行（agent 無法從對話按 Start task）；hook 的真實觸發待使用者在 Agent Hooks 面板確認後補驗。

### spec task 的執行方式

從 rng-engine spec（intent 3）起，`tasks.md` 的 task 以 Kiro 的 spec task 執行功能逐項執行（在 `tasks.md` 按 Start task），讓 `PreTaskExec` / `PostTaskExec` hook 真的觸發、task 打勾由 Kiro 記錄。對話只用於提問、撰寫 spec 與核准。project-bootstrap、kiro-automation 兩個 spec 是在對話中執行的（hook 尚未建立）。

### 與 Kiro spec 同步

AI-DLC 產出物是來源；Kiro spec 是同步的鏡像，兩者在同一個 commit 內更新。

| AI-DLC 產出物 | Kiro 檔案 |
|---|---|
| `ideation/intent-capture/intent-statement.md`、`ideation/scope-definition/scope-document.md` | `.kiro/steering/product.md` |
| `ideation/scope-definition/intent-backlog.md` | `.kiro/steering/product.md` 的「Intent 待辦」一節 |
| `inception/requirements-analysis/requirements.md` | `.kiro/specs/<label>/requirements.md` |
| 設計類產出物（`inception/domain-design/`、`construction/<unit>/functional-design/` 等） | `.kiro/specs/<label>/design.md` |
| `construction/<unit>/code-generation/code-generation-plan.md` | `.kiro/specs/<label>/tasks.md` |

Kiro spec 的 `<label>` 與 intent 目錄名稱去掉日期後相同，例如 intent `261204-project-bootstrap` 對應 `.kiro/specs/project-bootstrap/`。每份 Kiro spec 開頭註明對應的 AI-DLC intent 路徑。
