# Test Results：moon-block-throw

| 需求 | 測試 | 結果 |
|---|---|---|
| THROW-REQ-001 | 0–399 窮舉為 199 : 199 : 2；邊界 198/199、397/398；範圍外丟例外（PBT） | 通過 |
| THROW-REQ-002 | 記錄呼叫：恰好兩次 `int(0, 399)` | 通過 |
| THROW-REQ-003–005 | 9 種組合窮舉 | 通過 |
| THROW-REQ-006 | PBT：任意兩面恰好一種結果、左右互換相同 | 通過 |
| THROW-REQ-007 | 只有 sheng 成功、只有 li 不消耗次數 | 通過 |
| THROW-REQ-008 | PBT 1,000 次：結果 = classify(left, right)；toArray 欄位 | 通過 |
| THROW-REQ-009 | 160,000 組合窮舉：79,202 / 39,601 / 39,601 / 1,596 | 通過 |
| THROW-REQ-010 | 正式引擎 100,000 次，卡方 < df 3、α 1e-6 臨界值 | 通過 |

本 spec 測試：17 passed（1,425 assertions）；analyse、Pint 通過。
