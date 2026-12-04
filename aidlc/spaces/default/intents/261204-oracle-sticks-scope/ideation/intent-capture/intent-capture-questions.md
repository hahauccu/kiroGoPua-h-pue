# Intent Capture：問題

> Intent：`261204-oracle-sticks-scope`
> 回答方式：在對話中回覆題號和選項（例如「Q1 A」），或直接在每題的 `[Answer]:` 後面填寫。
> 選 X 時請寫出內容。標「建議」的是 Kiro 的預設建議，不代表已決定。

## Source Register

| 來源 | 內容 |
|---|---|
| `project-description.json` | 使用者的第一則需求原文 |
| 對話（2026-12-04） | 決定採用 AI-DLC 方法論、不安裝 aidlc 執行檔、同步產生 Kiro spec |

---

## Q1. [Product] 儀式流程要重現到什麼程度？

傳統流程：稟告問題 → 擲筊請示可否求籤 → 抽籤 → 擲筊確認是這支籤（常見要連續三次聖筊，失敗就重抽）→ 解籤。

A. 完整重現傳統流程
B. 簡化：抽籤後只要一次聖筊確認
C. 只做擲筊（是非題），抽籤另外做成獨立功能
D. 兩種模式都做：完整儀式 + 快速模式
X. Other (please specify)

[Answer]: X。流程只取傳統步驟 1、3、4、5：稟告問題 → 抽籤 → 擲筊確認這支籤 → 解籤。不做步驟 2（抽籤前擲筊請示）。

使用者描述的畫面流程（2026-12-04T06:28:21Z）：

1. 使用者按「開始」。
2. 系統提示「在心中默想你要問的問題」。這個階段停 60 秒，或使用者按「想好了」提早結束。問題不需要輸入。
3. 播放籤筒搖動的波浪抽籤動畫，抽出一支籤。
4. 畫面出現兩個筊，使用者點一下開始擲筊。
5. 擲筊成功才可以看籤。失敗時，使用者可以選擇重抽或離開。
6. 重抽最多三次。

細節見 Q18–Q20。

## Q2. [Product] 「決策工具」具體怎麼運作？

A. 使用者輸入一個是非題，擲筊回答
B. 使用者輸入 2 個以上選項，逐一擲筊，第一個得到聖筊的選項勝出
C. 抽籤後，把籤詩的吉凶等級對應成行動建議
D. A、B、C 都要
X. Other (please specify)

[Answer]: X。看籤時要把籤詩的意思解釋清楚，作為決策參考。每首籤詩對應明確的吉或凶，並以英文標示。問題只在心中默想、不輸入，所以不做 A、B。（吉凶分級方式見 Q21）

## Q3. [Product] 使用哪一套籤詩？

A. 六十甲子籤（60 首，許多廟宇共用）
B. 觀音靈籤（100 首）
C. 媽祖籤（60 首）
D. 先做一套，資料結構支援之後加入更多套
X. Other (please specify)

[Answer]: A + D。先做六十甲子籤，整套流程做完、運作順暢後，再加入其他套籤詩。

## Q4. [Product] 解籤內容從哪裡來？

古籤詩原文應屬公有領域，但現代的白話解籤可能有著作權。

A. build time 用 AI 產生白話解籤，人工審稿後存成靜態資料（建議）
B. 只放古文原詩，不加白話解釋
C. 使用者自己撰寫解籤
X. Other (please specify)

[Answer]: A

## Q5. [Product] 需要帳號嗎？

A. 不需要，訪客即可使用，狀態存在 session（建議，評審測試最方便）
B. 可選擇登入，登入後保存紀錄
C. 必須登入才能使用
X. Other (please specify)

[Answer]: A

## Q6. [Product] 求籤紀錄與分享

A. 不保存
B. 保存在目前 session 的歷史紀錄
C. 保存到資料庫，並產生公開分享連結（例如 `/r/{uuid}`）
X. Other (please specify)

[Answer]: X。不用帳號。抽完、解完籤後，使用者可以輸入姓名。輸入後產生專屬連結，紀錄誰在什麼時間抽到哪支籤，之後可以透過連結回來看。（細節見 Q22）

## Q7. [Product] 介面語言

A. 只有繁體中文
B. 繁體中文 + 英文切換（建議，評審可能讀英文）
C. 英文為主，籤詩保留中文原文
X. Other (please specify)

[Answer]: X。預設英文，可切換成繁體中文。籤詩顯示中文原詩，旁邊有按鈕可以展開英文翻譯和英文解釋。吉凶也要有英文標示。

---

## Q8. [Developer] 擲筊的機率模型

A. 理想模型：聖筊 50%、笑筊 25%、陰筊 25%（建議）
B. 機率可在設定檔調整，預設理想模型
C. 依真實筊杯的物理特性模擬（不對稱機率）
X. Other (please specify)

[Answer]: X（未定）。依自然機率：每片筊有平面朝上、凸面朝上、立起三種狀態；要先了解擲筊文化與可能選項。研究結果見 `aidlc/spaces/default/knowledge/jiaobei-research.md`，細節見 Q23。

## Q9. [Developer] 要做「可驗證公平」嗎？

伺服器端一律用 CSPRNG。這題是問要不要額外讓使用者事後驗證結果沒被竄改。

A. 不做，只用 CSPRNG
B. 做 commit-reveal：先公開 seed 的 hash，事後揭露 seed，使用者可自行驗證
C. 先不做，列為之後的獨立 intent
X. Other (please specify)

[Answer]: A

## Q10. [Developer] 前端技術

A. Livewire starter kit（Blade + Livewire）
B. Vue starter kit（Inertia + Vue）
C. React starter kit（Inertia + React）
D. 不用 starter kit，Blade + Alpine.js
X. Other (please specify)

[Answer]: X（看過 demo 後依建議）。不用 starter kit（無帳號）：Blade + Alpine.js + three.js（Vite 打包），後端提供 JSON 端點；前端只送出動作，播放伺服器回傳的結果。

## Q11. [Developer] Property-based test 的做法

Pest 沒有內建 property-based testing。

A. 使用現成 PHP 套件（例如 `giorgiosironi/eris`），bootstrap 時驗證與 Pest 相容
B. 自己寫輕量 generator 與迴圈，搭配 Pest
C. 由 Kiro 在 bootstrap 時評估後提出建議
X. Other (please specify)

[Answer]: X（依建議）。先試 Kiro spec 內建的 property-based testing；若不支援 PHP / Pest，改用 Pest 搭配自寫 generator（B）。測試注入固定 seed 的 `Random\Randomizer`，正式環境用 `Random\Engine\Secure`。

## Q12. [Developer] 部署平台

A. Laravel Cloud
B. Fly.io
C. Render
D. 自架 VPS
E. 還沒決定，bootstrap 不處理部署
X. Other (please specify)

[Answer]: X。repo 是公開的，部署由使用者在自己的機器上處理；平台、主機、帳號、連線資訊都不進 repo。repo 只放與平台無關的部署準備（`.env.example`、建置指令、正式環境檢查清單）。

## Q13. [Developer] 資料庫

A. SQLite（建議，最簡單，評審不需額外設定）
B. MySQL
C. PostgreSQL
X. Other (please specify)

[Answer]: B。要有資料庫（評估過不用資料庫的做法後，使用者選擇有資料庫）。正式環境用使用者部署的 MySQL；本機先用 SQLite。

---

## Q14. [Lead] 參加 Kiroween 2026 的哪個類別？

以下是 Kiroween 2025 的類別，2026 年可能不同，請確認或提供官方規則連結。

A. Resurrection（復興已消失的技術）
B. Frankenstein（拼接不相干的技術）
C. Skeleton Crew（可重複使用的骨架）
D. Costume Contest（介面設計）
X. Other (please specify)

[Answer]: A（依建議）。2026 年官方類別名稱待使用者確認。

## Q15. [Lead] 時程

A. 評審免費測試期限是 2027-01-29，請另外告訴我提交截止日
X. Other (please specify)

[Answer]: A（依建議）。提交截止日未提供。

## Q16. [Lead] 後續機制 intent 走哪一條 AI-DLC 路線？

- express：需求 → 程式碼 → 建置測試，沒有設計階段（Kiro spec 的 design.md 會很薄）
- classic：完整 Inception（需求、單元拆分、交付規劃）+ 每個 Unit 的設計與程式碼，每個階段都要核准

A. bootstrap 走 express，核心機制（擲筊、抽籤、解籤）走 classic（建議）
B. 全部走 classic
C. 全部走 express
X. Other (please specify)

[Answer]: X（依建議）。project-bootstrap、kiro-automation、deployment 走 express；其餘 16 個走 classic。

## Q17. [Lead] EARS 需求的內文語言

A. 關鍵字英文、內文繁中，例如「WHEN 使用者送出問題, THE 系統 SHALL 產生擲筊結果」（建議）
B. 全英文
C. 全繁中，例如「當使用者送出問題時，系統應產生擲筊結果」
X. Other (please specify)

[Answer]: A

---

## Q18. [Product] 擲筊怎樣才算「成功」？

A. 擲一次，得到聖筊就成功；笑筊、陰筊都算失敗（建議，和「點一下開始擲筊」一致）
B. 要連續三個聖筊，中間任何一次不是聖筊就算失敗
X. Other (please specify)

[Answer]: A

## Q19. [Product] 「重抽最多三次」怎麼算？用完之後怎麼辦？

依理想機率（聖筊 50%）、成功條件為 Q18 A 計算。

次數：

A. 第一次抽籤加上重抽 3 次，總共最多 4 次。全部失敗的機率是 1/16（6.25%）
B. 包含第一次總共 3 次。全部失敗的機率是 1/8（12.5%）

用完之後：

C. 顯示「今日緣分未到」之類的訊息，結束這一輪，可以按「開始」重新來過
D. 顯示訊息後，同一個 session 要等一段時間才能再開始

X. Other (please specify)

[Answer]: B（包含第一次總共 3 次）。三次都失敗後，顯示「今日緣分未到，建議明天再來」，畫面只有一個「重試」按鈕，按下後回到首頁。伺服器不強制冷卻時間。

## Q20. [Developer] 次數限制由誰負責？

規則規定抽籤和擲筊結果只能由伺服器產生。這題問的是「重抽次數」和「60 秒默想」要不要也由伺服器把關。

A. 重抽次數由伺服器記錄在 session，重新整理頁面也不會歸零；60 秒默想只是前端提示，伺服器不檢查（建議）
B. 兩者都由伺服器把關，例如未滿 60 秒又沒有按「想好了」時，伺服器拒絕抽籤
C. 兩者都只在前端處理
X. Other (please specify)

[Answer]: A

---

## Q21. [Product] 吉凶怎麼分級？

六十甲子籤傳統上有多個等級（例如上上、上吉、中吉、中平、下下，各廟版本略有不同）。

A. 保留傳統等級，並對應到英文，例如 上上 = Great Fortune、下下 = Great Misfortune
B. 只分「吉 / 凶」兩級（Good / Bad）
C. 三級：吉 / 平 / 凶（Good / Neutral / Bad）
X. Other (please specify)

[Answer]: A

## Q22. [Product] 專屬連結的細節

A. 姓名選填：不填姓名也能產生連結；連結用無法猜測的隨機 ID，知道連結的人都能看（建議）
B. 姓名必填才能產生連結；其餘同 A
C. 連結只有建立者的瀏覽器能看（綁 session）
X. Other (please specify)

[Answer]: A

---

## Q23. [Developer] 擲筊機率的具體設定

研究摘要（見 `aidlc/spaces/default/knowledge/jiaobei-research.md`）：

- 每片筊落地有三種狀態：平面朝上（p）、凸面朝上（q）、立起（s），p + q + s = 1。
- 兩片獨立落地：聖筊 = 2pq，笑筊 = p²，陰筊 = q²，立筊 = 1 − (1 − s)²。
- 真實筊杯的 p 和 q 不完全相等，所以聖筊只會等於或低於 50%。Jordan（1982）認為實際上很接近 50%。
- 立筊沒有找到可靠的實測數據，只知道非常少見。

機率：

A. p = q，每片立起 s = 0.5%：聖筊約 49.5%、笑筊約 24.75%、陰筊約 24.75%、立筊約 1%（建議；原型目前用這組）
B. p = q，每片立起 s = 0.05%：立筊約 0.1%，幾乎看不到
C. 加入輕微偏差，例如 p = 0.45、q = 0.545、s = 0.5%：聖筊約 49%、笑筊約 20%、陰筊約 30%
D. 參數放在設定檔，預設 A

立筊在流程中的處理：

E. 這次不算，直接再擲一次，不消耗抽籤次數（建議；原型目前這樣做）
F. 當成特殊彩蛋，例如「神明親臨」，直接算成功
X. Other (please specify)

[Answer]: A + E。左右兩片筊各自獨立計算：平面朝上 49.75%、凸面朝上 49.75%、立起 0.5%（整數權重 199 : 199 : 2，每片用 `random_int(0, 399)`）。組合結果：聖筊 49.50%、笑筊 24.75%、陰筊 24.75%、立筊約 1.00%。立筊：顯示「神明顯靈」，再擲一次，不消耗抽籤次數。

---

## Q25. [Product] 擲筊結果的英文文案

使用者希望結果直接寫成 "God says OK"、"God laughs"、"God says nothing" 這類說法。

對應方式：

A. 聖筊 = God says OK；笑筊 = God laughs；陰筊 = God says no；立筊 = God says nothing（神明不明白，再擲一次）
B. 聖筊 = God says OK；笑筊 = God laughs；陰筊 = God says nothing；立筊另取一句
X. Other (please specify)

主詞：

C. "God"（使用者原案）
D. "The gods"（台灣廟宇是多神信仰，各廟主神不同）
X. Other (please specify)

[Answer]: 主詞 D（The gods）。對應方式依研究調整後由使用者核准：

| 結果 | 標題（EN） | 說明（EN） | 標題（中） | 說明（中） |
|---|---|---|---|---|
| 聖筊 | The gods say OK. | One flat, one round. This is your stick. | 聖筊：神明應允 | 一平一凸，就是這支籤。 |
| 笑筊 | The gods laugh. | They smile and say nothing. Draw again with a clear heart. | 笑筊：神明笑而不答 | 也許心裡已有答案。靜下心，再抽一次。 |
| 陰筊 | The gods say no. | Not this stick, or not this time. | 陰筊：神明不允 | 不是這支籤，或時機未到。 |
| 立筊 | The gods are here. | A block stands on its edge, a rare sign of their presence. Throw again to hear their answer. | 立筊：神明顯靈 | 筊杯立起，極為罕見。再擲一次，聽神明的回答。 |

## Q24. [Developer] MySQL 的細節

A. 本機或 Docker 上的 MySQL，開發、測試都用它
B. 雲端或主機商的 MySQL，正式環境用它；本機開發與測試用 Docker MySQL
C. 正式環境用 MySQL；Pest 測試用 SQLite in-memory 加快速度（建議，但要注意兩者 SQL 差異）
X. Other (please specify)

另請提供 MySQL 版本。連線資訊只放在 `.env`，不會進 repo。

[Answer]: X。正式環境 MySQL 由使用者部署；本機開發先用 SQLite。（MySQL 版本、測試用資料庫待確認）
