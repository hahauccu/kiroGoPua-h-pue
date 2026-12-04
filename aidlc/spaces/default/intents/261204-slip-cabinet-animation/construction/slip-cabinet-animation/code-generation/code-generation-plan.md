# Code Generation Plan：slip-cabinet-animation

## 做法

```
resources/js/scene/cabinetPlan.js   純函式：常數與櫃子座標、drawerCell(n)、drawerLabel(n)、isValidFortune(f)、TIMELINE、
                                    SLIP_REST、cabinetPose(number, t)、slipLayout(fortune)、footprint()；不 import three、不碰 DOM
resources/js/scene/slipCabinet.js   櫃子、匾額、60 個抽屜（面板 canvas 貼圖、內盒、銅把手）、籤詩紙網格與 canvas 貼圖；
                                    createSlipCabinet(stage)：play(fortune)、reset()、phase
resources/js/scene/views.js         加 cabinet、slip 兩個視角（共用檔，第二輪經主 agent 同意後修改）
resources/js/stage.js               掛上籤詩櫃；data-scene-debug 時 window.__oracle 加 cabinet（主 agent 修改）
tests/js/slip-cabinet-probes.mjs    validity()、cells()、labels()、runs()、layouts()、timeline()、footprint()、framing()
tests/Feature/Scene/SlipCabinetTest.php
```

- 櫃子沿用原型：`CABINET = { x: -2.9, z: -1.4, rotY: 0.62 }`；`COLS = 10`、`ROWS = 6`、`CELL = 0.22`；`CAB_W = 2.38`、`CAB_H = 1.52`、`CAB_D = 0.46`、`CAB_Y = 1.38`（櫃身中心高度，底座高 0.62）。櫃子座標的 +z 是正面法向量 `N = (sin 0.62, 0, cos 0.62)`；`toWorld(local)` 與 `toLocal(world)` 是純函式的繞 Y 旋轉加平移。
- `drawerCell(n)`：`col = (n − 1) % 10`（右數）、`row = floor((n − 1) / 10)`（上數）；抽屜中心 `x = CAB_W/2 − 0.09 − (col + 0.5) × CELL`、`y = CAB_Y + CAB_H/2 − 0.1 − (row + 0.5) × CELL`、`z = CAB_D/2 + 0.004`（櫃子座標），另附世界座標。
- `drawerLabel(n)`：`stickLabel(n)`（stickPlan.js）去掉頭尾的「第」「首」，與 `Stick::numeral()` 比對。
- `isValidFortune(f)`：照 CAB-REQ-001；字數用 `[...s].length`。`play()` 先檢查，不合法就 reject，不改任何狀態。
- `TIMELINE = { approach: 1.3, seek: 0.7, open: 0.7, lift: 0.6, present: 0.9 }`，共 4.2 秒。
- `cabinetPose(number, t)`（t 為 0–4.2 秒，超出範圍先夾住；無狀態，所以同樣輸入一定同樣輸出）回傳 `{ drawer: { index, pull, glow }, slip: { visible, pos, normal, top, scale } }`：
  - seek：`glow = 0.5 × sin²(2πu)`；open：`pull = 0.3 × easeOut(u)`；之後 `pull = 0.3`。其他抽屜不在回傳值裡，由 three 模組設為 0（probe 展開成 60 格陣列檢查 CAB-REQ-005）。
  - 籤詩紙起點：抽屜 n 拉開後的內部 `(x, y + 0.02, z + 0.3 − 0.05)`，平躺（`normal` 朝上，`top` 朝櫃內）、`scale 0.35`；lift：上升 0.3、`scale → 0.7`；present：飛到 `SLIP_REST`、`scale → 0.85`。
  - 朝向一律是「平躺姿勢繞櫃子的 x 軸轉 θ」，θ 由 0 轉到正對 `slip` 鏡頭的角度，所以 `normal`、`top` 自然是互相垂直的單位向量。`slip` 視角的鏡頭放在櫃子中心線上（`pos − look` 落在 N 與 +y 構成的平面），才能只用一個旋轉軸正對鏡頭。
  - `SLIP_REST.pos = VIEWS.slip.pos + 0.8 × 視線方向`；`fitView()` 只沿視線把鏡頭往後拉，所以直式畫面的籤詩紙仍在視線上。
- 視角（數值第二輪截圖再微調）：`cabinet` = 櫃身中心 + 3.1 N + (0, 0.25, 0)，看向櫃身中心（原型）；`slip` = 正面中心 + 1.9 N + (0, 0.1, 0)，看向正面中心。CAB-REQ-011 由 probe 以垂直視角 42°（測試同時檢查 `stage.js` 有 `PerspectiveCamera(42`）把 60 個抽屜面四角與最後的籤詩紙四角投影到 NDC，必須在 [−1, 1] 內。
- `slipLayout(fortune)`：照原型 `drawSlip` 的座標，回傳 `{ width: 600, height: 1180, glyphs: [{ ch, x, y, size, role }] }`，順序為 label、ganzhi、4 句、grade、title、seal。右欄 label 從 y = 230 起（字 62），ganzhi 接在 label 後 40；4 句的欄 x = 386、290、194、98（字 84、行距 1.13）；等級框 y = 850（字 66）；title 5 字橫排在紅帶；seal 2 字在 (112, 1030)。slipCabinet.js 依這份清單畫字，canvas 只多畫紙色、雜點（`hash01(number, i)`）、雙框、紅帶、分隔線與印章底色。
- `footprint()`：底座矩形（2.48 × 0.54）加上拉開抽屜的 0.3，回傳四角世界座標；CAB-REQ-010 計算到地墊與籤筒圓心的距離。
- three.js 模組照 stickCylinder.js：每段一個 `stage.tween()`（approach 與 present 段同時 `stage.moveCamera()`），每幀呼叫 `cabinetPose(number, 段起點 + u × 段長)`；不使用 `requestAnimationFrame`、`setTimeout`、`setInterval`，減少動態效果時跟著 tween 立刻完成。phase：`idle` → `approaching` → `seeking` → `opening` → `lifting` → `presenting` → `presented`。`reset()`：抽屜關回、發光歸零、籤詩紙隱藏、phase 回 `idle`、鏡頭回 `home`；播放中呼叫 `play()` 或 `reset()` 會拋錯。
- PBT（Pest 產生、Node 批次執行）：
  - CAB-REQ-005、006、007：籤號 1–60 與 1–300 段的進度切分（遞增、最後為 1），每次 10 組交給 Node，`runs: 15`；同一組跑兩次比對完全相同。
  - CAB-REQ-008：Pest 以 `$rng->int(0x4E00, 0x9FFF)` 產生中文字，組出 label 1–5 字、ganzhi 1–2 字、4 句 1–7 字、grade 為 null 或 1–2 字的籤詩，每次 20 份，`runs: 15`；另外把 60 首 `PoemResource` 輸出全部排一次。
  - CAB-REQ-001：固定的合法與不合法範例（缺欄位、籤號 0／61／2.5／"3"、3 句、8 字、grade 3 字等）。
  - CAB-REQ-002：掃描 `resources/js/` 所有檔案，不得含 60 首中任何一句；`slipCabinet.js` 畫字只來自 `slipLayout(fortune)`。
- 畫面：puppeteer（port 8772）開首頁，用真的 `POST /ritual/start`、`/ritual/draw`、`/ritual/throw`（直到聖筊，立筊再擲；用完 3 次就重來）與 `GET /ritual/fortune` 取得籤詩，交給 `window.__oracle.cabinet.play()`，在 seeking、opening、presented 三段截圖，並確認拉出的抽屜編號與籤詩紙上的籤號等於伺服器回傳。

## 步驟

- [ ] 1. cabinetPlan.js：格位、編號、驗證、時間軸、每幀姿勢、籤詩紙排版、底座範圍
  - _Requirements: CAB-REQ-001, CAB-REQ-003, CAB-REQ-004, CAB-REQ-005, CAB-REQ-006, CAB-REQ-007, CAB-REQ-008, CAB-REQ-009, CAB-REQ-010_
- [ ] 2. views.js 加 cabinet、slip 視角
  - _Requirements: CAB-REQ-006, CAB-REQ-011_
- [ ] 3. slipCabinet.js：櫃子與抽屜網格、抽屜面與籤詩紙貼圖、play／reset／phase
  - _Requirements: CAB-REQ-001, CAB-REQ-002, CAB-REQ-005, CAB-REQ-009, CAB-REQ-012_
- [ ] 4. entry：掛上籤詩櫃，debug 時 `window.__oracle.cabinet`
  - _Requirements: CAB-REQ-013_
- [ ] 5. 測試（範例、窮舉與 PBT）、植入錯誤檢查、截圖確認
  - _Requirements: 全部_
