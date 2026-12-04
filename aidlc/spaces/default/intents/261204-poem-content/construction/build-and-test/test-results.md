# Test Results：poem-content

## 自動測試

整套 194 passed（5,903 assertions）；lint、analyse 通過。

| 需求 | 測試 |
|---|---|
| CONT-REQ-001–003 | PoemContentTest：匯入為草稿、任一筆錯就整批不寫、已發布不被覆蓋 |
| CONT-REQ-004 | PoemContentTest：PBT 50 次（任意合格草稿通過；已審稿或少一字被拒） |
| CONT-REQ-005 | PoemContentTest：草稿不算已發布 |
| CONT-REQ-006–009 | PoemContentTest：佇列順序與上限、合併後未審稿、4 種錯誤批次都不寫入（含單數 "God"） |
| CONT-REQ-010、011 | PoemContentTest：H7 定義檔與指示內容 |
| CONT-REQ-012 | NoRuntimeLlmTest：arch test 與 LLM 網址掃描 |

spec-test-skeleton（H3）在撰寫期間真實觸發 3 次，第 2 次抓到 `CONT-REQ-008/009` 這種寫法不含完整的 `CONT-REQ-009`，測試名稱已改為寫出完整 ID。

## H7 真實驅動翻譯（2026-12-04T14:27–14:32Z）

| 批次檔 | 首數 | 合併結果 | 佇列剩餘 |
|---|---|---|---|
| `liushi-jiazi-002-011.json` | 10 | 成功 | 49 |
| `liushi-jiazi-012-021.json` | 10 | 成功 | 39 |
| `liushi-jiazi-022-031.json` | 10 | 成功 | 29 |
| `liushi-jiazi-032-041.json` | 10 | 成功 | 19 |
| `liushi-jiazi-042-051.json` | 10 | 成功 | 9 |
| `liushi-jiazi-052-060.json` | 9 | 成功 | 0 → 停止 |

第一批由 agent 手動寫入；之後每次存檔都由 Kiro 的 PostFileSave 觸發 H7，agent 依 H7 的指示合併、取佇列、寫下一批，直到佇列為空。usage log 記錄 6 次批次檔存檔（每次 repo-guard allow + usage-log）。

## 狀態

- 60 首都有原詩、英譯、中英解籤；`poems:validate` 0 個格式錯誤。
- 第 1 首為已發布；第 2–60 首為草稿，等待使用者提供**出處**與**吉凶等級**。
- 60 首的翻譯與解籤都是 `reviewed: false`，需要人工審稿後才能用 `poems:validate --complete`。
