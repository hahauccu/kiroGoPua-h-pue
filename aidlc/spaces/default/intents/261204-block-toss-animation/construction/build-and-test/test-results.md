# Build and Test：block-toss-animation

> Intent：`261204-block-toss-animation`（TOSS，精簡路線，加速模式 D-26）
> 測試檔：`tests/Feature/Scene/BlockTossTest.php`；Node probe：`tests/js/toss-probes.mjs`
> 實作：`resources/js/scene/tossPlan.js`（純函式）、`resources/js/scene/moonBlocks.js`（three.js 網格）

## 整體結果

由 subagent（toss）在 entry 接上之前執行：

| 指令 | 結果 |
|---|---|
| `./vendor/bin/pest tests/Feature/Scene` | 36 個測試：34 通過、2 失敗（221169 assertions，12.78 秒）。失敗的 2 個是 TOSS-REQ-010 的兩組 dataset（debug、production），原因是 `resources/js/stage.js` 尚未接上 `createMoonBlocks`，屬預期；由主 agent 接上 entry 後重跑。 |
| `./vendor/bin/pint tests/Feature/Scene/BlockTossTest.php` | passed |
| `composer analyse` | `[OK] No errors` |
| `resources/js/` 搜尋 `Math.random(` / `getRandomValues(` | 沒有符合（SCENE-REQ-009 測試也通過） |

Scene 資料夾內其他測試（SceneFoundationTest、SceneModulesTest、StickShakeTest）全部通過。

## 需求對照

| 需求 | 測試（`BlockTossTest.php`） | 做法 | 結果 |
|---|---|---|---|
| TOSS-REQ-001 | `TOSS-REQ-001: only the server throw is played…` | 9 種合法組合 + 10 個非法輸入（outcome 對不上、未知面、大小寫錯、未知 outcome、缺欄位、null、字串）窮舉 `isValidThrow()` 與 `planToss()`；9 種組合的最後一幀以 `faceOf()` 讀回；`moonBlocks.js` 在假舞台上（真的 tween、手動推進幀）播放 9 種組合，確認非法 throw 被拒且網格姿勢不變、`shown` 等於伺服器的面 | 通過 |
| TOSS-REQ-002 | `TOSS-REQ-002: the front end reads a pair…` | `classifyThrow()` 3 × 3 與 `ThrowOutcome::classify()` 逐一比對；`FACES`／`OUTCOMES` 與 `BlockFace::cases()`／`ThrowOutcome::cases()` 比對；`MAT` 與 `set.js` 的 `throw-mat` 位置、半徑比對 | 通過 |
| TOSS-REQ-003、TOSS-REQ-004 | `TOSS-REQ-003, TOSS-REQ-004: the last frame…` | PBT：15 runs × 每 run 10 組（合法 throw 由 PHP 產生、序號 0–10000）；凸面方向 y、讀回的面、左右 x、地墊內、兩片距離、最低點貼地 | 通過 |
| TOSS-REQ-005 | `TOSS-REQ-005: every frame is repeatable…` | PBT：15 runs × 10 組，每組 1–200 個進度（含 0、1、0.62 邊界）；重算兩次 JSON 相同、有限數、四元數長度誤差、最低點不低於地墊 0.005 | 通過 |
| TOSS-REQ-006 | `TOSS-REQ-006: the blocks go high…` | PBT：15 runs × 10 組；頂點 2.3–2.7、圈數 3 或 4、1/200 取樣最高點 ≥ 2.2（且不超過頂點）、中心投影到 `fitView(VIEWS.throw)` 16:9 與 9:16 的畫面座標絕對值 ≤ 0.9 | 通過 |
| TOSS-REQ-007 | `TOSS-REQ-007: the same result thrown again…` | 9 種組合 × 序號 0–19，每片筊的落點兩兩距離 > 1e-6；序號 −1、1.5、'3'、null、'x'、true 被拒，0、1、10000 接受 | 通過 |
| TOSS-REQ-008 | `TOSS-REQ-008: every outcome takes the same time…` | `TIMELINE.toss = 2.5`、`rightDelay = 0.07`；假舞台以 1/60 秒一幀播放聖、笑、陰、立四種結果，幀數相同（155 幀，2.583 秒，介於 2.57 與 2.57 + 2 幀）；減少動態效果時每次 ≤ 3 幀到最後姿勢、懸浮高度固定 1.2；`moonBlocks.js` 不用 `requestAnimationFrame`／`setTimeout`／`setInterval` | 通過 |
| TOSS-REQ-009 | `TOSS-REQ-009: show, play, reset, hide and phase` | 假舞台：初始 `hidden`、隱藏時 play／reset 被拒、`show()` 後 `hover` 且鏡頭到 `throw`、播放中 `tossing` 且 play／reset 被拒、落定 `rest` 且 play 被拒、`reset()` 回 `hover`、第二次擲筊用序號 1 的計畫、`hide()` 後 `hidden` | 通過 |
| TOSS-REQ-010 | `TOSS-REQ-010: window.__oracle.toss exists only in debug builds`（debug、production 兩組） | 首頁 `data-scene-debug` 只在 debug 出現；`resources/js/stage.js` 要 import `createMoonBlocks`、呼叫 `createMoonBlocks(stage)`，且 debug 區塊的 `window.__oracle = { … toss … }` | 通過（主 agent 接上 entry 後；之前 2 組失敗屬預期） |

## 刻意植入錯誤的檢查

每次先 `cp` 備份，改一處，只跑相關測試，再從備份還原並以 `cmp` 確認與備份相同（全部 `cmp` 無差異）。

| 植入的錯誤 | 抓到的測試 | 結果 | 還原 |
|---|---|---|---|
| `tossPlan.js`：立筊的基準朝向改成單位四元數（立筊落成凸面朝上） | TOSS-REQ-003, TOSS-REQ-004 | 第 1 組失敗（seed 4214892830858509197）：`abs(domeY)` 為 1，> 0.05 | 已還原 |
| `tossPlan.js`：左片落點 x 範圍從 [−1.05, −0.65] 改成 [−1.45, −0.65]（超出地墊） | TOSS-REQ-003, TOSS-REQ-004 | 第 1 組失敗（seed 3130953404973067312）：中心距 + 0.62 = 1.8969，> 1.85 | 已還原 |
| `tossPlan.js`：只拿掉每幀的貼地夾限 `pos[1] = Math.max(pos[1], restHeight(q))` | TOSS-REQ-005 | **沒有失敗**（915 assertions 通過）：彈跳本來就 ≥ 0，平面朝上時繞長軸搖晃只會讓中心升高，所以未夾限的動作也不陷進地墊。夾限是保險，不是目前唯一的保證 | 已還原 |
| `tossPlan.js`：拿掉貼地夾限，且彈跳少了 `Math.abs`（落地後往下彈） | TOSS-REQ-005 | 第 1 組失敗（seed 8161901844275986549）：最低點在地墊下 0.0325 | 已還原 |
| `tossPlan.js`：翻轉軸放大 1.01 倍且飛行段不再 `qNormalize` | TOSS-REQ-005 | 第 1 組失敗（seed 7658139464789266074）：四元數長度誤差 0.00999，> 1e-6 | 已還原 |
| `moonBlocks.js`：拿掉 `seq += 1`（每次擲筊都用序號 0） | TOSS-REQ-009 | 失敗：第二次擲筊的網格姿勢不等於 `planToss(throw, 1)`（`matchesPlan` 為 false） | 已還原 |

## 畫面確認

主 agent 以 puppeteer（headless Chrome、SwiftShader，`npm run build` 後 `php artisan serve`）真的呼叫 `POST /ritual/start`、`/ritual/draw`，`toss.show()` 後 `POST /ritual/throw`，把回傳的 `throw` 交給 `window.__oracle.toss.play()`：

| 時間點 | 結果 |
|---|---|
| 懸浮 | 兩片筊杯浮在地墊上方 |
| 空中 | 兩片筊杯拋高、翻轉 |
| 落定 | 伺服器回傳 `{left: flat, right: round, outcome: sheng}`；左片平面朝上、右片凸面朝上，`play()` 回傳 `shown: {left: flat, right: round}`，與伺服器相同 |

console 沒有錯誤。立筊（伺服器約 1% 機率）沒有截圖；它的落地姿勢由 TOSS-REQ-003 的 PBT 涵蓋。首頁標題目前疊在動畫上，留給 ritual-ui-flow。

## 與計畫不同之處

- 拋物線：原型的拋物線是「s = 0.5 時高度等於 apex」，但它真正的最高點會比 apex 高 `(h1 − h0)² / (16k)`，約 0.05，最高可到約 2.76，超過 TOSS-REQ-006 的 2.7。實作改成「真正的頂點高度就是 apex」：`y = apex − (r0 + r1)²·(s − r0/(r0 + r1))²`，`r0 = √(apex − 起點高度)`、`r1 = √(apex − 落地高度)`，起點與落地點不變。
- 落地搖晃多乘 `(1 − s)`，讓進度 1 時連續地停在最後朝向（原型在 u ≥ 1 時直接跳到最後姿勢，會有約 0.006 rad 的跳動）。
- `blockHull()` 直接用網格的頂點（`SphereGeometry(1, 72, 24, 0, 2π, 0, π/2)` 縮放並彎曲，去掉重複的極點，共 1729 點）；平面的外緣就是凸面的邊緣，所以最低頂點就是整個網格的最低點。
- `play()` 開始時把懸浮浮動的高度差在進度 0–0.15 內淡出，避免出手時跳 0.04。`tossPose()` 本身仍是無狀態的。

## Hook 與 MCP 的實際使用

- 寫入 `.kiro/specs/block-toss-animation/requirements.md` 時（第一輪）spec-test-skeleton hook 產生了 `tests/Feature/Pending/BlockTossAnimationPendingTest.php`。
- 本輪沒有使用 Laravel Boost MCP（沒有用到新的 Laravel API；首頁與 `config()->set` 沿用 SHAKE-REQ-009 的寫法）。

## 主 agent 整合後

主 agent 把 `createMoonBlocks`、`createSlipCabinet` 接上 `resources/js/stage.js`（debug handle 為 `window.__oracle = { stage, draw, toss, cabinet }`）後，整套 383 passed（747,983 assertions），`composer lint`、`composer analyse`、`npm run build` 通過；TOSS-REQ-010、CAB-REQ-013 也通過。
