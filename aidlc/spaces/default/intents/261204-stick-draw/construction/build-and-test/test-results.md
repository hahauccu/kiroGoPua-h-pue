# Test Results：stick-draw

| 需求 | 測試 | 結果 |
|---|---|---|
| DRAW-REQ-001 | 記錄呼叫：恰好一次 `int(1, 60)` | 通過 |
| DRAW-REQ-002 | PBT 1,000 次 | 通過 |
| DRAW-REQ-003 | 正式引擎 120,000 次，卡方 < df 59、α 1e-6 臨界值 | 通過 |
| DRAW-REQ-004 | 60 首窮舉 | 通過 |
| DRAW-REQ-005 | 60 組互異；1 甲子、6 甲戌、11 乙酉、14 丙寅、60 癸亥；2 為甲寅（非乙丑） | 通過 |
| DRAW-REQ-006 | 範圍外 PBT | 通過 |
| DRAW-REQ-007 | 12 個中文數字資料點 | 通過 |
| DRAW-REQ-008 | 陰陽同屬 PBT | 通過 |

整套：151 passed（5,363 assertions）；lint、analyse 通過。
