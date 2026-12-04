# Test Results：poem-catalog

| 需求 | 測試 | 結果 |
|---|---|---|
| POEM-REQ-001、003 | PoemCatalogTest：載入 60 首，干支與 `Stick` 相同 | 通過 |
| POEM-REQ-002 | PoemCatalogTest：查詢、不存在的籤號與籤詩套、路徑穿越名稱被拒 | 通過 |
| POEM-REQ-003 | PoemValidatorTest：數量、順序、干支錯誤 | 通過 |
| POEM-REQ-004 | PoemValidatorTest：4 個錯誤樣本 + PBT 300 次（任意字串 ⇔ 是否為七個漢字） | 通過 |
| POEM-REQ-005 | PoemValidatorTest：8 個等級的英文與判斷 | 通過 |
| POEM-REQ-006、007 | PoemValidatorTest：等級、英譯、解籤、來源、審稿欄位 | 通過 |
| POEM-REQ-008 | PoemValidatorTest：待完成籤詩的內容欄位必須為 null | 通過 |
| POEM-REQ-009 | PoemCatalogTest：`poems:validate` 成功、`--complete` 失敗、未知籤詩套失敗；PoemValidatorTest：incomplete 清單 | 通過 |
| POEM-REQ-010 | PoemValidateHookTest：dry run、真實執行並寫日誌、略過其他檔案、定義檔 | 通過 |
| POEM-REQ-011 | PoemCatalogTest：第一首已發布、59 首待完成 | 通過 |

## 未完成的內容

59 首原詩尚未取得可靠的文字來源（查到的網站以圖片呈現詩文，或文字有亂碼）。依 poem-format「永遠不要改動原詩」，不以 AI 補寫。由 poem-content spec 處理，需要使用者提供來源。
