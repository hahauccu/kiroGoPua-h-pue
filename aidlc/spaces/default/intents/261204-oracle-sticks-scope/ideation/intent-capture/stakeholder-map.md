# Stakeholder Map

> Intent：`261204-oracle-sticks-scope`，Ideation 1.1 Intent Capture

| 角色 | 是誰 | 在意什麼 | 影響的決定 |
|---|---|---|---|
| 英文使用者 | 評審與一般訪客 | 不懂中文也能完成儀式、看懂籤意 | 預設英文、英文翻譯與解釋、"The gods" 文案（Q7、Q25） [來源：使用者] |
| 中文使用者 | 熟悉求籤文化的訪客 | 儀式和用語道地 | 繁中切換、傳統吉凶等級、立筊與笑筊的傳統解讀（Q7、Q21、Q25） [來源：使用者、jiaobei-research.md] |
| Kiroween 評審 | 活動評審 | 免費、可完整操作；`.kiro/` 與心得文展現的 Kiro 使用深度 | 不用付費 LLM、spec 數量與品質、hooks、MCP、PBT（kiroween-judging.md） [來源：使用者] |
| 開發者 | 使用者本人（victor） | 一次處理一個機制、規格先行；部署細節不公開 | AI-DLC 手動流程、每個 spec 先 commit、部署在自己機器上處理（Q12） [來源：使用者] |
| 籤詩審稿者 | 使用者本人（假設） | AI 產生的英譯與解籤正確、不冒犯 | 開發時產生、人工審稿後才進資料（Q4） [來源：假設] |
| Kiro | AI 助手 | 規則明確、可驗證 | steering、spec、hooks 的設計 [來源：專案規則] |

## Assumptions

- 籤詩內容由使用者本人審稿；如果另有審稿者，需要在 poem-content spec 中註明。
- Kiroween 2026 的參賽類別仍沿用 Resurrection，名稱待使用者依官方規則確認。
- 評審免費測試期限 2027-01-29 的年份是依時程推定，使用者已同意（Q15 A）。
- 評審以英文為主要閱讀語言。
