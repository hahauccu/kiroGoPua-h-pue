# Requirements Analysis：問題

> Intent：`261204-kiro-automation`（KIRO，express）
> 回答方式：在對話中回覆題號和選項，或直接在 `[Answer]:` 後面填寫。標「建議」的是 Kiro 的建議。

## Source Register

| 來源 | 內容 |
|---|---|
| `project-description.json` | 使用者的評分重點：steering 2–3 份含負面範例；hooks 3–4 個要真的在跑 |
| `intent-backlog.md` 第 2 列 | steering：ritual-rules、laravel-conventions、poem-format；hooks：存檔跑 Pint + Pest、spec → 測試骨架、migration 提醒、擋 `.kiro` 被 gitignore、使用日誌 |
| kiro.dev/docs/ide/whats-new-v1/hooks、hooks/types、hooks/actions（2026-12-04） | hook 檔案格式 `.kiro/hooks/*.json`；檔案類 trigger 只對 agent 的修改觸發；command 從 STDIN 收 JSON；exit 2 可擋下 PreToolUse；預設逾時 30–60 秒 |
| 實測（2026-12-04） | agent 可以寫入 `.kiro/hooks/`（`.kiro/settings/` 不行） |

---

## Q1. [Lead] spec task 要怎麼執行？

`PreTaskExec` / `PostTaskExec` 只在用 Kiro 的 spec task 執行功能（在 `tasks.md` 按 Start task）時才會觸發。到目前為止，我是在對話中直接實作、手動打勾，這兩個 trigger 從來沒觸發過。

A. 從下一個 spec（rng-engine）開始，改用 Kiro 的 spec task 執行功能逐項執行；對話用來問問題、寫 spec、核准（建議，最能證明「真的照規格走」，task 類 hook 也才會真的跑）
B. 維持在對話中實作；hook 只用檔案類與工具類 trigger
X. Other (please specify)

[Answer]: A（依建議）

## Q2. [Lead] 心得文要用什麼數據？

去年的「錯誤率 30% → 5%」需要前後比較。我們沒有「沒有 steering」的對照組，所以不能直接宣稱因果。可以誠實量到的數字：

A. 每次 agent 修改 PHP 檔，hook 自動跑檢查並記錄結果；心得文報告「agent 修改有 X% 第一次就沒通過檢查、全部在 commit 前修好」，以及「guard hook 擋下 Y 次違規」（建議）
B. 做一次小型對照：同一個小 task，關掉 steering 跑一次、開著跑一次，比較檢查失敗數（樣本很小，只能當示意）
C. A + B
X. Other (please specify)

[Answer]: A（依建議）

## Q3. [Developer] 使用日誌記錄什麼？存在哪？

repo 是公開的。

A. 只記錄中繼資料：時間、hook 名稱、觸發事件、檔案路徑（相對路徑）、檢查結果與數量、耗時；不記錄提示詞內容與檔案內容。存在 `.kiro/logs/usage.jsonl`，進 git（建議）
B. 同 A，但不進 git，只在寫心得文時整理成統計表
X. Other (please specify)

[Answer]: A（依建議）

## Q4. [Developer] hook 要做哪些？

| # | Hook | Trigger | 動作 | 會不會擋 |
|---|---|---|---|---|
| H1 | php-quality | PostFileSave（`.php`） | 對該檔跑 Pint 檢查與相關 Pest 測試，失敗時把錯誤交給 agent | 否（回報） |
| H2 | repo-guard | PreToolUse（寫檔工具） | 擋下寫入 `.env*`、擋下會讓 `.kiro` 被 gitignore 的 `.gitignore` 修改 | 是（exit 2） |
| H3 | spec-test-skeleton | PostFileSave（`.kiro/specs/*/requirements.md`） | 為每個還沒有測試的需求 ID 產生 Pest `->todo()` 測試 | 否 |
| H4 | migration-reminder | PostFileCreate（`database/migrations/*.php`） | 提醒 agent：檢查 SQLite / MySQL 相容、補 rollback、跑 migrate 測試 | 否 |
| H5 | usage-log | PostToolUse、Stop | 寫使用日誌（Q3） | 否 |
| H6 | poem-validate | PostFileSave（籤詩資料檔） | 驗證格式；之後由 poem-content spec 加上翻譯檢查 | 否 |

A. H1–H5 在本 spec 做；H6 在 poem-catalog（spec 6）做，因為那時才有籤詩資料格式（建議）
B. H1–H6 全部在本 spec 做（H6 先以佔位格式實作）
X. Other (please specify)

[Answer]: A（依建議）

## Q5. [Developer] hook 腳本用什麼寫？

A. PHP 腳本放在 `.kiro/hooks/bin/`，每個腳本都有 Pest 測試（餵入範例 STDIN JSON，檢查 exit code 與輸出），證明 hook 真的會動作（建議）
B. shell 腳本
X. Other (please specify)

[Answer]: A（依建議）

## Q6. [Developer] 三份新 steering 的載入方式

| 檔案 | 內容 | 載入方式 |
|---|---|---|
| ritual-rules.md | 儀式規則與數字（機率 199 : 199 : 2、3 次、立筊不計、文案）、「永遠不要」範例 | `always` |
| laravel-conventions.md | Laravel 12 慣例、測試寫法、Boost 查文件、「永遠不要」範例 | `fileMatch`：`app/**`、`routes/**`、`database/**`、`tests/**`、`config/**` |
| poem-format.md | 籤詩資料格式、干支順序、四句七言、著作權規則 | `fileMatch`：籤詩資料路徑（暫定 `resources/poems/**`） |

A. 照上表（建議）
B. 三份都設為 `always`
X. Other (please specify)

[Answer]: A（依建議）

## Q7. [Developer] 現有 4 份 `always` steering

目前 project-rules、product、tech、structure 都是 `always`；加上 ritual-rules 就是 5 份每次都載入。

A. structure.md 改為 `manual`（用 `#structure` 叫出）；其他維持 `always`（建議，減少每次對話的 context）
B. 全部維持 `always`
X. Other (please specify)

[Answer]: A（依建議）

## Q8. [Lead] 「永遠不要」範例的寫法

A. 每條規則附一組「錯誤寫法 → 正確寫法」的短程式碼，並標註會擋下它的 hook 或測試（建議，評審能看到規則與自動檢查的對應）
B. 只寫條列文字
X. Other (please specify)

[Answer]: A（依建議）
