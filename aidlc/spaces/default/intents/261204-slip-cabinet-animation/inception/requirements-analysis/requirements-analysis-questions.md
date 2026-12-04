# Requirements Analysis：問題

> Intent：`261204-slip-cabinet-animation`（CAB，精簡路線，加速模式 D-26：Kiro 代為決定）
> 依據：intent-backlog #16「60 格籤詩櫃、抽屜、籤詩飛出」、使用者要求「櫃子有抽屜動畫、籤詩看起來像真的」、原型 v3（`prototype.html` 第 233–276 行 `drawSlip`、第 411–463 行籤詩櫃、第 624–660 行 `playCabinet`／`resetCabinet`、第 768–780 行 `getSlip`）、ritual-rules「永遠不要 1」、SCENE-REQ-007、SCENE-REQ-009
> 查過的檔案：`resources/js/scene/stage.js`（`moveCamera` 只接受 `VIEWS` 的名稱，resize 時依名稱重新套用視角）、`resources/js/scene/views.js`、`resources/js/scene/stickPlan.js`、`resources/js/scene/stickCylinder.js`、`resources/js/scene/set.js`（地墊圓心 (0, 0.002, 0.6) 半徑 1.9）、`app/Http/Resources/PoemResource.php`、`app/Domain/Ritual/Stick.php`、`resources/poems/liushi-jiazi.json`（60 首都是 4 句、每句 7 字，等級為大吉、上吉、中吉、中平、下、下下）。本 spec 不用到新的 Laravel API。

## Q1. [Product] 動畫的輸入

A. 動畫只接受伺服器 `GET /ritual/fortune` 回傳的 JSON（用到 `number`、`label`、`ganzhi`、`lines`、`grade`）。抽屜依 `number` 決定，籤詩紙上的字全部取自這份 JSON。欄位不合法（籤號不是 1–60 的整數、`lines` 不是 4 句 1–7 字的字串等）時拒絕播放並保持原狀（建議，依 ritual-rules「永遠不要 1」）
B. 只接受 ritual 狀態的 `stick`（`number`、`label`），籤詩紙先畫示意文字
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q2. [Product] 櫃子的位置與編號

A. 沿用原型：櫃子放在 (-2.9, 0, -1.4)、繞 Y 軸轉 0.62，在場景左後方，避開籤筒（(0, 0.75, -0.9)，半徑 0.5）與紅色地墊。10 欄 × 6 列，格寬 0.22；1 號在右上角，由右往左、由上往下編號；抽屜面貼米色紙籤，直書中文數字（如「二十七」，與 `Stick::numeral()` 相同）；櫃頂有「籤詩櫃」匾額（建議）
B. 由左往右編號
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q3. [Developer] 鏡頭怎麼移動

A. 在 `views.js` 加兩個固定視角：`cabinet`（正面略偏上，看得到全部 60 個抽屜）與 `slip`（靠近櫃子正面，籤詩紙停在鏡頭前）。不像原型那樣依籤號把鏡頭對準個別抽屜，因為 `stage.moveCamera()` 只接受命名視角，resize 時也依名稱重新套用；改由抽屜發光讓使用者看到是哪一格（建議，不改 `stage.js`）
B. 照原型逐格掃描、鏡頭對準第 n 格（需要在 `stage.js` 加「移到任意視角」的介面）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q4. [Product] 動畫段落

A. 沿用原型的順序：鏡頭移到 `cabinet` 視角（1.3 秒）→ 第 n 格抽屜面發光兩次（0.7 秒）→ 抽屜拉出 0.3（0.7 秒）→ 籤詩紙從抽屜裡平躺著升起 0.3、轉向鏡頭（0.6 秒）→ 鏡頭移到 `slip` 視角，籤詩紙同時飛到鏡頭前停住（0.9 秒）。每個籤號的段落長度都一樣，共 4.2 秒。展示完成後籤詩紙留在鏡頭前，直到 `reset()`（建議）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q5. [Product] 籤詩紙的外觀

A. 沿用原型 `drawSlip` 的版面：600 × 1180 的窄長紙、紙張雜點、紅色雙框、上方紅底「六十甲子籤」標題、右側直書籤號（`label`）與干支（`ganzhi`）、右下等級框（`grade.zh`）、4 句詩由右往左直書、左下「靈籤」印章。紙張雜點用 `hash01(籤號, i)` 而非 `Math.random()`。除了固定的套名與印章，紙上文字只來自伺服器 JSON，前端不帶任何詩文（建議）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q6. [Developer] 怎麼測

A. 照 stick-shake-animation 的模式：籤號 → 格位、每幀抽屜與籤詩紙姿勢、籤詩紙的排版（每個字畫在哪裡）都由不 import three、不碰 DOM 的純函式算出，Pest 經 `runJs()` 做窮舉與 property-based test；three.js 網格與 canvas 貼圖以 puppeteer 截圖確認（建議）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q7. [Developer] spec 17 之前怎麼確認畫面

A. 與 SHAKE-REQ-009 相同：`APP_DEBUG=true` 時 entry 才把籤詩櫃動畫掛到 `window.__oracle.cabinet`；puppeteer 以真的 `POST /ritual/start`、`/ritual/draw`、`/ritual/throw`（直到聖筊）與 `GET /ritual/fortune` 取得伺服器資料，再呼叫 `play()`（建議）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q8. [Product] 範圍

A. 只做 3D 籤詩櫃與籤詩紙的動畫。HTML 的籤詩閱讀畫面、英文翻譯、解籤由 ritual-ui-flow（spec 17）負責（建議，一個 spec 一個機制）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）
