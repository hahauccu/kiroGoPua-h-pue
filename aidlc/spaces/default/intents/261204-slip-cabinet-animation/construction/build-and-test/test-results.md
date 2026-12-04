# Test Results：slip-cabinet-animation

`./vendor/bin/pest tests/Feature/Scene`：45 passed、4 failed。失敗的 4 項是 CAB-REQ-013 與 TOSS-REQ-010（各 2 個 dataset），都在等主 agent 把動畫接上 entry（`resources/js/stage.js`），屬預期。本 spec 新增 12 個測試（含 dataset 共 13 項），其中 11 項通過。`composer analyse`（Larastan level 6）：No errors。`./vendor/bin/pint tests/Feature/Scene/SlipCabinetTest.php`：passed。`resources/js/` 沒有 `Math.random` 或 `getRandomValues`（SCENE-REQ-009 通過）。SceneModulesTest 的 SCENE-REQ-006 PBT 已自動涵蓋新加的 `cabinet`、`slip` 視角，通過。

整套 `composer test`、`composer lint`、`npm run build` 依平行工作規則沒有在這一輪執行，由主 agent 整合時跑。

## 做法摘要

- `resources/js/scene/cabinetPlan.js`：純函式（不 import three、不碰 DOM）。格位、編號、驗證、時間軸、每幀姿勢、籤詩紙排版、底座範圍、`cabinet`／`slip` 視角。
- `resources/js/scene/slipCabinet.js`：three.js 網格與 canvas 貼圖；`createSlipCabinet(stage)` 回傳 `play(fortune)`、`reset()`、`phase`、`openedNumber`、`slipNumber`。
- `resources/js/scene/views.js`：加入 `cabinet: CABINET_VIEWS.cabinet`、`slip: CABINET_VIEWS.slip`（視角由 cabinetPlan.js 以櫃子座標算出，確保鏡頭在櫃子中心線上）。
- `tests/js/slip-cabinet-probes.mjs`：`validity`、`cells`、`labels`、`runs`、`layouts`、`timeline`、`footprint`、`framing`，加上 `simulate`：在 Node 以假的 canvas（記錄 `fillText`）與假的 stage（真的 `createTweens`）執行 slipCabinet.js 本身，測 `play`／`reset`／`phase`、其他抽屜、畫到紙上的字。

## 需求對照

| 需求 | 測試 | 結果 |
|---|---|---|
| CAB-REQ-001 | 24 種輸入（合法 4 種，含 5 個擴充平面字的 label；不合法 20 種：缺 number、0、61、2.5、`"3"`、空／6 字 label、3 字或非字串 ganzhi、3／5 句、8 字句、空句、lines 是字串、grade 3 字、grade 缺 zh、grade 是字串、缺 grade、null、`[]`）；60 首 `PoemResource` 輸出全部合法；模組模擬：播放前後各 4 個不合法回應都 reject，段落、抽屜、籤詩紙、canvas 數量不變；原始碼中驗證在 `playing = true` 之前 | 通過 |
| CAB-REQ-002 | 掃描 `resources/js/` 全部檔案，不含 `liushi-jiazi.json` 240 句中任何一句；模組模擬：籤詩紙 canvas 收到的字與 `slipLayout()` 逐字相同，等於伺服器 label + ganzhi + 4 句 + grade.zh +「六十甲子籤」+「靈籤」；grade 為 null 時沒有等級字；slipCabinet.js 只有 3 處 `fillText`（籤詩字、抽屜編號、匾額） | 通過 |
| CAB-REQ-003 | 1–60 窮舉：欄 `(n−1) mod 10`、列 `floor((n−1)/10)`、座標公式、60 格互不相同、抽屜面在櫃子正面內、1 號 x 與 y 最大（右上）、世界座標來回轉換一致；不合法籤號丟錯；模組模擬中 `drawer-n` 的位置等於 `drawerCell(n)` | 通過 |
| CAB-REQ-004 | `drawerLabel(1–60)` 與 `Stick::numeral()` 逐一相同；模組模擬中 60 張抽屜貼圖畫出的字也相同 | 通過 |
| CAB-REQ-005、006、007 | PBT 15 批 × 10 組：任意籤號與 1–300 段遞增進度。005：只有 index n−1、拉出不遞減且在 0–0.3、最後 0.3、其他 59 格為 0、發光 0–0.5。006：全部有限、法向量與上方向量為單位向量且垂直（誤差 < 1e-12）、籤詩紙中心一直在櫃子正面之前、起點整張落在拉出的抽屜盒內、最後等於 `SLIP_REST`（每個籤號相同）、`SLIP_REST` 正面朝 `slip` 鏡頭。007：同一批在兩個 Node 程序各跑一次結果完全相同，同一程序重算也相同 | 通過 |
| CAB-REQ-005 | 模組模擬（60 fps 逐幀）：27 號與 3 號播放時其他 59 個抽屜的位移與發光每幀都是 0；結束時只有該格拉出 0.3 | 通過 |
| CAB-REQ-008 | PBT 15 批 × 20 份：以 U+4E00–U+9FFF 組出 label 1–5 字、ganzhi 1–2 字、4 句 1–7 字、grade 為 null 或 1–2 字；每字方框在 600 × 1180 內、兩兩不重疊、順序正確；60 首真實籤詩全部排一次；最長情況（5 + 2 + 4×7 + 2 字）另排一次 | 通過 |
| CAB-REQ-009 | 段落 approach、seek、open、lift、present 合計 4.2 秒；段落名稱與鏡頭視角；模組模擬 60 fps 下兩個籤號都是 252 幀；減少動態效果時 ≤ 6 幀到最後姿勢；不用 `requestAnimationFrame`、`setTimeout`、`setInterval` | 通過 |
| CAB-REQ-010 | 底座、頂冠與拉開抽屜的地面範圍四角，到地墊圓（(0, 0.6)、r 1.9）與籤筒圓（(0, −0.9)、r 0.5）的距離 ≥ 0.3（實際約 0.83 與 1.21） | 通過 |
| CAB-REQ-011 | 16:9 與 9:16、垂直視角 42°（並確認 `stage.js` 有 `PerspectiveCamera(42,`）：`cabinet` 視角下 60 個抽屜面（關上與拉開各 4 角）都在 NDC [−1, 1] 內（最大約 0.69／0.77）；`slip` 視角下籤詩紙 4 角在畫面內（最大約 0.82／0.20），中心在視線上（< 1e-9），正面朝鏡頭 | 通過 |
| CAB-REQ-012 | 模組模擬：段落依序 approaching → seeking → opening → lifting → presenting → presented；播放中 `play()`、`reset()` 都 reject；`reset()` 後 idle、抽屜全關、發光 0、籤詩紙隱藏、鏡頭回 home；之後播放 3 號成功，回傳 `{number: 3, opened: 3}` | 通過 |
| CAB-REQ-013 | debug 時首頁有 `data-scene-debug`；entry 有 `createSlipCabinet(stage)` 且 `window.__oracle = { … cabinet … }` | **失敗（預期）**：entry 尚未接上，等主 agent 修改 `resources/js/stage.js` |

## 刻意植入錯誤的檢查

每次先把檔案 `cp` 到 `/tmp/cabinet/*.bak`，改壞、只跑相關測試，再複製回來並以 `filecmp`（逐位元組）確認與備份相同。全部已還原。

| 植入的錯誤 | 結果 |
|---|---|
| `drawerCell` 的欄改成 `min((n−1) mod 10, 8)`（9 號與 10 號同一格） | CAB-REQ-003 失敗（Failed asserting that 8 is identical to 9） |
| slipCabinet.js 的 `apply()` 讓所有抽屜跟著拉出 | 純函式 PBT 仍通過（它不經過 three 模組）；CAB-REQ-005 模組模擬失敗（其他抽屜位移 0.30000000000000004，應為 0） |
| 字數改用 UTF-16 長度 `s.length` | CAB-REQ-001 失敗（5 個擴充平面字的 label 被拒） |
| 在 slipCabinet.js 的註解寫入第 1 首第 1 句 | CAB-REQ-002 失敗 |
| 最後姿勢的角度少轉 10% | CAB-REQ-005／006／007 測試在 PBT 前的「正面朝鏡頭」檢查失敗（0.5689 ≠ 0.5802） |
| 籤詩紙起點只退 0.05（會穿出抽屜面板） | CAB-REQ-005／006／007 PBT 第 1 組失敗（seed 4144914240014109881，0.58725 > 0.534），並印出重現指令 |

另試了一個把 `paintSlip()` 移到 `playing = true` 之前的改動，但它仍在驗證之後，行為等價，測試通過；這不算有效的植入錯誤，未列入上表。

## 其他檢查（不屬於需求）

以 `/tmp/cabinet/clip.mjs` 對 60 個籤號每 5 ms 取樣籤詩紙面上的點，檢查是否穿過拉開的抽屜面板、抽屜底板或櫃身。第一版的 present 段直接線性移動，在 t = 3.53 秒穿過抽屜面板；改成 z 方向用 easeOut（先往外）、x／y 用 easeInOut 之後，60 個籤號都沒有穿模。

## 畫面確認

主 agent 以 puppeteer（headless Chrome、SwiftShader，`npm run build` 後 `php artisan serve`）真的呼叫 `POST /ritual/start`、`/ritual/draw`、`/ritual/throw`（第一擲即聖筊），再把 `GET /ritual/fortune` 的 JSON 交給 `window.__oracle.cabinet.play()`：

| 時間點 | 結果 |
|---|---|
| opening | 鏡頭在櫃子正面，「七」號抽屜拉出，其他 59 格關著 |
| presented | 籤詩紙正對鏡頭：「六十甲子籤」、「第七首」、「乙丑」、伺服器回傳的 4 句詩（首句「雲開月出正分明」）、「上吉」、「靈籤」印 |

`openedNumber` = 7、`slipNumber` = 7，與伺服器籤號相同；console 沒有錯誤。首頁標題目前疊在畫面上，留給 ritual-ui-flow。

## Hook 與 MCP

- 這一輪沒有觀察到 hook 觸發的輸出（subagent 在對話中執行，未經 spec task 的 Start task）。`tests/Feature/Pending/SlipCabinetAnimationPendingTest.php` 仍在；主 agent 再存一次 requirements.md 後，spec-test-skeleton hook 應會刪除已覆蓋的項目。
- Laravel Boost `search-docs` 查詢 API resource 的 `resolve()`，文件沒有直接說明；改以 `vendor/laravel/framework/src/Illuminate/Http/Resources/Json/JsonResource.php` 第 112 行的 `public function resolve($request = null)` 確認，Larastan 也通過。

## 主 agent 整合後

主 agent 把 `createMoonBlocks`、`createSlipCabinet` 接上 `resources/js/stage.js`（debug handle 為 `window.__oracle = { stage, draw, toss, cabinet }`）後，整套 383 passed（747,983 assertions），`composer lint`、`composer analyse`、`npm run build` 通過；TOSS-REQ-010、CAB-REQ-013 也通過。
