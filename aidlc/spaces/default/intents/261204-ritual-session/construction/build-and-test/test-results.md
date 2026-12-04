# Test Results：ritual-session

整套 219 passed（6,883 assertions）；lint、analyse 通過。

| 需求 | 測試 | 結果 |
|---|---|---|
| RITE-REQ-001 | RitualStateTest：開始清除上一輪 | 通過 |
| RITE-REQ-002 | RitualStateTest：抽籤只呼叫 `int(1, 60)`、次數加 1 | 通過 |
| RITE-REQ-003 | RitualStateMachineTest（PBT 500 組 × 1–40 步） | 通過 |
| RITE-REQ-004、005 | RitualStateTest：聖筊確認、記錄時間、擲筊呼叫兩次 `int(0, 399)` | 通過 |
| RITE-REQ-006 | RitualStateTest：連續兩次立筊後次數仍為 1、籤不變 | 通過 |
| RITE-REQ-007 | RitualStateTest：失敗、失敗、用完；PBT 400 輪中「用完」只發生在第 3 次 | 通過 |
| RITE-REQ-008 | PBT：只有 confirmed 有可開的籤，且最後一擲是聖筊 | 通過 |
| RITE-REQ-009 | PBT：籤號只在抽籤、開始、離開時改變 | 通過 |
| RITE-REQ-010 | RitualStateTest：7 種不允許的操作都丟例外、不呼叫亂數；PBT 與獨立模型一致 | 通過 |
| RITE-REQ-011 | RitualStateTest：離開回到 idle | 通過 |
| RITE-REQ-012 | RitualSessionTest：伺服器端 session 跨實例保存 | 通過 |
| RITE-REQ-013 | RitualStateTest：9 種竄改資料；RitualSessionTest：4 種 session 值 | 通過 |

## 刻意植入錯誤的檢查

把 `withThrow()` 改成「立筊也消耗次數」（違反 ritual-rules 永遠不要 4）：

- 第一版 PBT 只比對階段，**沒抓到**（立筊時階段不變）；只有 RITE-REQ-006 的範例測試失敗。
- 在 PBT 的模型加入「每一步的抽籤次數」比對後，PBT 在第 22 組失敗，並回報 seed 與重現指令。
- 還原後全部通過。

spec-test-skeleton（H3）在建立需求時產生 13 個 pending 測試（隨 spec commit 一起進 repo），全部覆蓋後由 H3 刪除。
