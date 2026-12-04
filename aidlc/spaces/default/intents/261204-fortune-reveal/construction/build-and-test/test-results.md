# Test Results：fortune-reveal

整套 240 passed（7,154 assertions）；lint、analyse 通過。

| 需求 | 測試 | 結果 |
|---|---|---|
| REVL-REQ-001、002 | 第 1 首：完整欄位結構、原詩、大吉 / Great Fortune、吉 / Favorable、4 句英譯 | 通過 |
| REVL-REQ-003 | 確認第 42 首時帶 `?number=1&stick=1` 與 `X-Stick`，仍回第 42 首（下下） | 通過 |
| REVL-REQ-004 | idle、默想、已抽籤、失敗 4 種階段都回 409 且無籤詩內容 | 通過 |
| REVL-REQ-005 | PBT 60 組：每一步之後請求籤詩，200 ⇔ confirmed，籤號等於狀態；409 不含 `lines` | 通過 |
| REVL-REQ-006 | 把第 7 首改成草稿的目錄：回 404，不含詩文 | 通過 |
| REVL-REQ-007 | `Cache-Control: no-store, private` | 通過 |
| REVL-REQ-008 | 路由名稱、GET、`throttle:ritual` | 通過 |

## 刻意植入錯誤的檢查

把「只有聖筊才能開籤」改成「抽到籤就能開」（`revealableStick()` 換成 `stick`）：REVL-REQ-005 的 PBT 在第 1 組失敗並回報 seed。還原後通過。

spec-test-skeleton（H3）建立需求時產生 8 個 pending 測試，全部覆蓋後由 H3 刪除。
