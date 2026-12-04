# Requirements Analysis：問題
> Intent：`261204-stick-shake-animation`（SHAKE，精簡路線，加速模式 D-26：Kiro 代為決定）
> 依據：原型 v3 的搖籤動畫（使用者要求「真實的搖晃」「籤有編號」）、D-20、ritual-rules「永遠不要 1」、SCENE-REQ-009

## Q1. [Product] 動畫的輸入
A. 動畫只接受伺服器 `/ritual/draw` 回傳的 `stick` 物件（`number`、`label`）；掉出來的那支籤畫上伺服器給的 `label`。籤號不合法（不是 1–60 的整數）時拒絕播放（建議，依 D-20）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q2. [Product] 籤筒裡其他籤的編號
A. 籤筒露出 36 支籤，每支編號都不同，而且都不等於抽中的籤號；畫面上不會有兩支同號的籤（建議，真實籤筒一號一支）
B. 沿用原型：其他籤隨意編號，可能重複
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q3. [Developer] 搖晃時的抖動從哪來
A. 由籤號與籤的位置經雜湊函式算出（同一個籤號每次動畫都一樣），不呼叫 `Math.random()`（建議，依 SCENE-REQ-009）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q4. [Product] 動畫段落
A. 沿用原型：籤筒轉正、鏡頭移到抽籤視角 → 舉起傾斜 → 沿籤筒軸向短促搖晃 3.8 秒，所有籤各自抖動、抽中那支慢慢滑出 → 滑落地面彈兩下、籤筒放下 → 撿起來朝鏡頭展示籤號。首頁閒置時籤筒緩慢旋轉（減少動態效果時不轉）（建議）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q5. [Developer] spec 17 之前怎麼確認畫面
A. `APP_DEBUG=true` 時頁面加上 `data-scene-debug`，entry 才把 `window.__oracle`（舞台與搖籤動畫）掛出來；puppeteer 以真的 `POST /ritual/start`、`/ritual/draw` 取得伺服器籤號，再呼叫動畫。正式環境（`APP_DEBUG=false`）不掛（建議）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q6. [Developer] 怎麼測
A. 動畫的計畫（籤號分配、抖動參數）與每幀姿勢由不碰 DOM、不 import three 的純函式算出，Pest 經 `runJs()` 做 property-based test；畫 canvas 貼圖與建立網格的部分以 puppeteer 截圖確認（建議，延續 scene-foundation）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）
