# Requirements Analysis：問題

> Intent：`261204-block-toss-animation`（TOSS，精簡路線，加速模式 D-26：Kiro 代為決定）
> 依據：原型 v3 的擲筊動畫（`prototype.html` 第 383–410、581–621、677–683 行；使用者要求「拋得更高」「真實感」）、intent backlog #15「拋高、落地、停在伺服器給定的面」、ritual-rules「永遠不要 1」、SCENE-REQ-007、SCENE-REQ-009
> 查過的程式：`App\Domain\Ritual\BlockFace`、`ThrowOutcome::classify()`、`BlockThrow::toArray()`（`POST /ritual/throw` 的 `throw` 欄位）、`resources/js/scene/stage.js`、`set.js`（`throw-mat`）、`views.js`（`throw` 視角）、`stickPlan.js`／`stickCylinder.js`（模式範例）

## Q1. [Product] 動畫的輸入

A. 動畫只接受伺服器 `POST /ritual/throw` 回傳的 `throw` 物件（`left`、`right` 為 `flat`／`round`／`standing`，`outcome` 為 `sheng`／`xiao`／`yin`／`li`）。面不合法，或 `outcome` 和兩片的面對不上時，拒絕播放並保持原狀（建議，依 ritual-rules「永遠不要 1」）
B. 只接受 `outcome`，由前端決定哪片是平面、哪片是凸面
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q2. [Developer] 前端怎麼確認 `outcome` 和兩片的面一致

A. 前端有一個 `classifyThrow(left, right)`，只用來檢查伺服器的資料是否自相矛盾；Pest 窮舉 3 × 3 組合與 PHP `ThrowOutcome::classify()` 比對（建議，同 SHAKE-REQ-006 的做法）
B. 不檢查，直接相信 `left`、`right`
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q3. [Product] 動畫段落與「拋高」

A. 沿用原型 v3：兩片筊懸在鏡頭前方（擲筊視角）輕輕上下浮動 → 拋起，頂點離地墊 2.3–2.7、空中翻 3–4 圈，右片晚 0.07 秒出手 → 落在紅色地墊上彈跳、搖晃後靜止。整段 2.5 秒，每次長度相同（建議，使用者已核准原型）
B. 拋得更高（頂點 3 以上），鏡頭跟著往上看
X. Other (please specify)

[Answer]: A（Kiro 代為決定）。原型的鏡頭跟拍需要改共用的 stage；本 spec 改為要求整個軌跡都在固定的擲筊視角內（16:9 與直立手機都要），不必移動鏡頭。

## Q4. [Developer] 落點、翻轉方向從哪來

A. 由伺服器結果與「這個頁面第幾次擲筊」的序號經 `hash01()` 算出：同樣的結果與序號每次動畫都一樣，連擲兩次同樣結果時落點不同；不呼叫 `Math.random()`（建議，依 SCENE-REQ-009）
B. 只由伺服器結果決定（每次聖筊的動畫完全一樣）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q5. [Product] 「停在伺服器給定的面」怎麼定義

A. 以筊杯凸面的方向（局部 +Y 軸）在世界座標的 y 分量判斷：`round` 凸面朝上 ≥ 0.99、`flat` 平面朝上（凸面朝下）≤ −0.99、`standing` 立起，絕對值 ≤ 0.05。左片落在地墊左半、右片落在右半（鏡頭看過去的左右），兩片都整個在地墊內、彼此不重疊、靜止時貼在地墊上（建議）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q6. [Developer] 物理真實感要做到多少

A. 不用物理引擎；軌跡與旋轉是可重現的公式（拋物線 + 翻轉衰減 + 落地彈跳與搖晃），另外要求任何一幀筊杯都不能陷進地墊（筊杯形狀的最低點不低於地墊表面）（建議，不增加套件，也能用 PBT 驗證）
B. 加入物理引擎（例如 cannon-es），再把結果「導」到伺服器的面
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q7. [Product] 動畫要不要顯示結果文字

A. 不顯示。本 spec 只負責 3D 動畫；結果標題與說明（"The gods say OK." 等）與按鈕由 spec 17 ritual-ui-flow 處理（建議，一個 spec 一個機制）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q8. [Developer] 介面與怎麼測

A. 照 stick-shake-animation 的模式：純函式模組 `tossPlan.js`（驗證、計畫、每幀姿勢，不 import three、不碰 DOM）由 Pest 經 `runJs()` 做 property-based test；three.js 模組 `moonBlocks.js` 提供 `show()`、`play(throw)`、`reset()`、`hide()` 與 `phase`，以 puppeteer 截圖確認。debug 時掛到 `window.__oracle.toss`（建議）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）
