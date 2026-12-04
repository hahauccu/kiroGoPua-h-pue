# Decision Log

> Intent：`261204-oracle-sticks-scope`，Ideation 1.7 Approval and Handoff
> 每項決定的完整選項與使用者原話見 `../intent-capture/intent-capture-questions.md` 與 `../../audit/`。

| ID | 決定 | 被排除的選項 | 來源 |
|---|---|---|---|
| D-01 | 採用 AI-DLC 方法論，但不安裝 aidlc 執行檔，手動建立資料夾與檔案；同步產生 Kiro spec | 安裝 aidlc CLI 與 hooks | 對話 |
| D-02 | AI-DLC 產出物為正本，Kiro spec 為同一 commit 內的鏡像，共用需求 ID | 兩套各自維護 | 對話 |
| D-03 | 流程：稟告 → 抽籤 → 擲筊確認 → 解籤，不做抽籤前請示 | 完整傳統流程、雙模式 | Q1 |
| D-04 | 問題只在心中默想，不輸入；60 秒或「想好了」 | 輸入問題 | Q1 |
| D-05 | 擲一次聖筊即成功 | 連續三聖筊 | Q18 |
| D-06 | 含第一次最多 3 次；用完顯示「今日緣分未到」，只有「重試」回首頁，不強制冷卻 | 4 次、冷卻時間 | Q19 |
| D-07 | 重抽次數由伺服器記錄；60 秒只是前端提示 | 兩者都由伺服器把關、都在前端 | Q20 |
| D-08 | 每片筊獨立：平面 : 凸面 : 立起 = 199 : 199 : 2 | 50/25/25 理想模型、偏差模型 | Q8、Q23 |
| D-09 | 立筊：「The gods are here」，再擲一次，不計次數 | 立筊直接算成功 | Q23、Q25 |
| D-10 | 擲筊文案以 "The gods" 為主詞 | "God" | Q25 |
| D-11 | 決策輸出：清楚解釋籤意，附明確吉凶；保留傳統等級並對應英文 | 是非題擲筊、多選項擲筊、二或三級吉凶 | Q2、Q21 |
| D-12 | 先做六十甲子籤，資料結構支援多套 | 觀音一百籤、媽祖籤 | Q3 |
| D-13 | 英譯與解籤在開發時用 AI 產生、人工審稿、存成靜態資料 | 只放原詩、使用者自寫 | Q4 |
| D-14 | 預設英文、可切繁中；中文原詩旁有按鈕展開英文翻譯與解釋 | 只有繁中、英文為主 | Q7 |
| D-15 | 不需要帳號 | 選擇性或強制登入 | Q5 |
| D-16 | 選填姓名產生專屬連結，隨機 ID、公開可看，存資料庫 | 不保存、只存 session、綁 session | Q6、Q22 |
| D-17 | 不做可驗證公平，只用 CSPRNG | commit-reveal | Q9 |
| D-18 | 有後端也有資料庫：本機 SQLite，正式 MySQL（使用者部署） | 無資料庫（cookie session + 簽章網址）、純前端 | Q13、Q24、對話 |
| D-19 | 前端：Blade + Alpine.js + three.js（Vite），JSON 端點；不用 starter kit | Livewire、Vue、React starter kit | Q10 |
| D-20 | 3D 動畫以「先拿結果、再播放」實作，不用物理引擎決定結果 | 物理引擎模擬 | rough-mockups |
| D-21 | PBT：先試 Kiro 內建；不支援 PHP 時改 Pest + 自寫 generator；測試用固定 seed | 第三方 PBT 套件 | Q11 |
| D-22 | repo 公開：部署細節、密鑰不進 repo，由使用者在機器上處理 | repo 內放平台設定 | Q12 |
| D-23 | 19 個 intent；3 個 express、16 個 classic | 10 個 intent；全部同一路線 | Q16、對話 |
| D-24 | EARS 關鍵字英文、內文繁中 | 全英文、全繁中 | Q17 |
| D-25 | 每個 spec 先 commit、再實作；心得文數據只用實際紀錄 | 事後補文件、估計數字 | kiroween-judging.md |
| D-26 | 加速模式：Kiro 依建議作答、核准預先授權、精簡路線 | 每階段等待使用者核准 | 使用者「一路做到完」 |
| D-27 | 原詩採 gods-birth.com／台灣好廟網通行版（pdways 校對）；等級採 60 首齊全的 `level_spiritfile`，新增「大吉」等級，「上上」英文改為 Supreme Fortune | `level_jianan`（只有 12 首、含非標準「中下」）；AI 補寫 | 使用者提供 poems-60 (1).json |
