# Code Generation Plan：block-toss-animation

## 做法

```
resources/js/scene/tossPlan.js     純函式：FACES、OUTCOMES、classifyThrow()、isValidThrow()、BLOCK 尺寸、MAT、HOVER、TIMELINE、
                                   小型四元數工具、blockHull()、lowestPoint()、faceOf()、planToss(throw, seq)、tossPose(plan, i, u)、
                                   hoverPose(i, elapsed)；不 import three、不碰 DOM
resources/js/scene/moonBlocks.js   筊杯網格（原型的彎月形半橢球）；createMoonBlocks(stage)：show()、play(throw)、reset()、hide()、phase
tests/js/toss-probes.mjs           validity()、classify()、finals()、flights()、variety()、projections()、timeline()、mat()
tests/Feature/Scene/BlockTossTest.php
```

共用檔（主 agent 修改）：

```
resources/js/stage.js              createMoonBlocks(stage)；currentToss()；debug 時 window.__oracle = { stage, draw, toss }
tests/Feature/Scene/StickShakeTest.php  SHAKE-REQ-009 比對的字串改成新的 window.__oracle 那一行
```

- 筊杯形狀：沿用原型 `BL = 0.62, BH = 0.22, BW = 0.26, BEND = 0.22`，凸面為局部 +Y、平面為 −Y，彎曲為 `z -= BEND·(x/BL)² − BEND/2`。尺寸常數放在 `tossPlan.js`，網格與純函式共用同一組數字。
- `blockHull()`：在同一個彎月形上取固定的取樣點（凸面經緯格點 + 平面外緣），`lowestPoint(q, pos)` 回傳旋轉後的最低 y。靜止高度 = 讓最低點貼在地墊表面（`MAT.y = 0.002`），取代原型用 `Box3` 量的 `restHeight()`。
- 最後朝向 `qT = yaw(ψ) · base(face)`：`round` 為單位四元數、`flat` 為繞 X 轉 π、`standing` 為繞 X 轉 −π/2；ψ 在 ±0.6 之間。`faceOf(q)` 以凸面方向 y 分量讀回面（> 0.9 round、< −0.9 flat、絕對值 < 0.2 standing，其餘 null）。
- `planToss(throw, seq)`：先 `isValidThrow()`，seq 必須是非負整數。落點 `left x ∈ [−1.05, −0.65]、z ∈ [0.35, 0.8]`，`right x ∈ [0.65, 1.05]、z ∈ [0.45, 0.9]`（保證 TOSS-REQ-004 的距離）；ψ、翻轉軸、圈數 3 + ⌊2·hash⌋、頂點 2.3 + 0.4·hash，都由 `hash01(seq · 16 + i, k)` 與面的代碼算出。
- `tossPose(plan, i, u)` 是無狀態的：飛行段（u < 0.62）沿用原型的拋物線（起點為 HOVER、頂點在 s = 0.5）與 `slerp(q0, qT, e)` 再左乘繞翻轉軸的 `turns · 2π · (1 − e)`；落地段彈跳 `0.18·|sin(2.6πs)|·(1 − s)^2.2` 與搖晃（flat 0.34、standing 0.05、round 0.03 rad，指數衰減）。每幀 `y = max(y, 貼地高度(q))`，保證不陷進地墊（TOSS-REQ-005）；u = 1 時精確等於落點與 qT。右片的 0.07 秒延遲由 `moonBlocks.js` 傳給 `stage.tween()` 的 delay。
- 懸浮：`HOVER = [(−0.3, 1.2, 1.7), (0.3, 1.2, 1.7)]`、朝向繞 Y 轉 π/2；`hoverPose(i, elapsed)` 上下 0.04·sin(2.2t + i)，減少動態效果時不動。
- `moonBlocks.js`：所有動作只經 `stage.tween()`、`stage.moveCamera('throw')`，不用 `requestAnimationFrame`／`setTimeout`；擲筊序號在每次 `play()` 成功開始時加一。`play()` 回傳 `{ left, right, shown: { left, right } }`，`shown` 由網格的 quaternion 經 `faceOf()` 讀回。
- 鏡頭：用既有的 `throw` 視角，不跟拍（不需要改 `stage.js` 的介面）。TOSS-REQ-006 的投影檢查在 probe 中以 `fitView(VIEWS.throw, aspect)`、視角 42° 自行算相機基底，不 import three。
- PBT：Pest 產生合法 `throw`（3 × 3 取一，`outcome` 由 PHP `ThrowOutcome::classify()` 算出）、序號 0–10000 與 1–200 個任意進度，一次交給 Node 跑 10 組（15 runs）。非法輸入另外窮舉固定清單（未知面、`outcome` 對不上、缺欄位、null、seq 為負數或小數）。
- TOSS-REQ-002：Node 輸出 9 種組合的 `classifyThrow()`，Pest 與 `ThrowOutcome::classify(BlockFace::from(...))` 逐一比對；`FACES` 與 `BlockFace::cases()` 的值比對。地墊常數 `MAT` 與 `set.js` 的 `buildSet().mat` 比對。
- 畫面：主 agent 接上 entry 後，puppeteer 開首頁（port 8771），真的呼叫 `/ritual/start`、`/ritual/draw`、`/ritual/throw`，把回傳的 `throw` 交給 `window.__oracle.toss.play()`，在懸浮、空中頂點、落定三個時間點截圖，並確認 `shown` 等於伺服器的面；立筊另外用 `play({left:'standing', right:'flat', outcome:'li'})` 截圖看立起的樣子。

## 步驟

- [ ] 1. tossPlan.js：驗證、組合判定、形狀取樣、計畫與每幀姿勢
  - _Requirements: TOSS-REQ-001, TOSS-REQ-002, TOSS-REQ-003, TOSS-REQ-004, TOSS-REQ-005, TOSS-REQ-006, TOSS-REQ-007_
- [ ] 2. moonBlocks.js：網格、show／play／reset／hide／phase、懸浮浮動、減少動態效果
  - _Requirements: TOSS-REQ-001, TOSS-REQ-008, TOSS-REQ-009_
- [ ] 3. entry 接上擲筊動畫與 debug handle（主 agent）
  - _Requirements: TOSS-REQ-010_
- [ ] 4. 測試（範例與 PBT）、植入錯誤檢查、截圖確認
  - _Requirements: TOSS-REQ-001, TOSS-REQ-002, TOSS-REQ-003, TOSS-REQ-004, TOSS-REQ-005, TOSS-REQ-006, TOSS-REQ-007, TOSS-REQ-008, TOSS-REQ-009, TOSS-REQ-010_
