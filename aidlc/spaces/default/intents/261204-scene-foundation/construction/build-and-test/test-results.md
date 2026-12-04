# Test Results：scene-foundation

整套 303 passed（167,931 assertions，大多是 tween PBT 的逐項檢查）；lint、analyse（Larastan level 6）、`npm run build` 通過。本 spec 新增 18 個測試。

建置大小：`three` chunk 526.59 kB（gzip 130.11 kB）、`stage` entry 61.49 kB（含 Alpine.js，gzip 22.48 kB）。

| 需求 | 測試 | 結果 |
|---|---|---|
| SCENE-REQ-001 | `three` 在 package.json 與 package-lock.json 都是 0.187.0、有 `alpinejs`；`resources/views/`、`resources/js/` 沒有 CDN 網址 | 通過 |
| SCENE-REQ-002 | Vite input 含 `resources/js/stage.js`、`manualChunks` 拆出 three；首頁載入該 entry | 通過 |
| SCENE-REQ-003 | Node 實際建立場景：背景色、霧（8–18）、三盞燈與主光陰影、地板與紅色地墊接收陰影、五種共用材質；首頁 canvas 在標題前 | 通過 |
| SCENE-REQ-004 | 英文、中文提示文字；`x-show`／`x-cloak`；WebGL 偵測失敗時 `failed = true` | 通過 |
| SCENE-REQ-005 | PBT 20 批 × 10 組：1–6 個 tween、1–200 個每幀間隔（含負數、0、長時間停頓），檢查進度遞增、只完成一次、promise 只 resolve 一次、不早也不晚完成、間隔限制在 0–0.05 | 通過 |
| SCENE-REQ-006 | PBT 10 批 × 20 個長寬比（0.3–3）× 3 個視角：注視點不變、方向誤差 < 1e-9、距離 = 原距離 × max(1, 1.3 / 長寬比) | 通過 |
| SCENE-REQ-007 | PBT 中約 1/5 的組合開啟減少動態效果：每個 tween 第一幀就以進度 1 完成；燭光固定為 14 | 通過 |
| SCENE-REQ-008 | PBT 8 批 × 25 組尺寸與像素比（含 0、負數、3、4）：寬高至少 1、像素比不超過 2；stage 在 resize 時套用 | 通過 |
| SCENE-REQ-009 | `resources/js/` 沒有 `Math.random()`／`getRandomValues()`；正反例 6 組確認檢查本身有效 | 通過 |
| SCENE-REQ-010 | `createStage()` 回傳 add、tween、sleep、moveCamera、onFrame、materials、dispose；Alpine 資料不含 three.js 物件 | 通過 |

## 開發中找到的問題

冒煙測試（tween 長 0.1 秒、延遲 0.02 秒、每幀 0.03 秒）時，tween 在第 4 幀累計時間剛好到期，進度卻是 0.9999999999999998，晚一幀才完成。原因是每幀時間相加有浮點誤差。改成進度大於 1 − 1e-9 就算完成，並把這個例子寫成測試。

## 刻意植入錯誤的檢查

- tween 完成後不從排程移除：SCENE-REQ-005 的 PBT 在第 1 組失敗（finishes exactly once）。
- 忽略減少動態效果：SCENE-REQ-005／007 的 PBT 在第 2 組失敗。
- 在 `views.js` 加一個用 `Math.random()` 的函式：SCENE-REQ-009 失敗。

三者都已還原。

## 畫面確認（puppeteer + headless Chrome，`npm run build` 後以 `php artisan serve` 執行）

| 情境 | 結果 |
|---|---|
| 1280×800，WebGL（SwiftShader） | `data-stage-ready="true"`，canvas 1280×800；看得到地板、燭光與紅色地墊，標題疊在上方 |
| 停用 WebGL（`--disable-webgl`） | canvas 隱藏，底部顯示 "3D could not start in this browser. Everything else still works." |
| 按「繁體中文」後 | `<html lang="zh-TW">`，標題「求籤」，舞台正常 |
| 390×844 手機、減少動態效果 | canvas 390×844；直式畫面相機拉遠，紅色地墊整個在畫面內 |

console 沒有錯誤。截圖在本機 `/tmp/aidlc/scene-*.png`，不進 repo。

## Hook 與 MCP

- spec-test-skeleton（H3）建立需求時產生 10 個 pending 測試；全部覆蓋後再存一次需求，H3 刪除 `SceneFoundationPendingTest.php`。
- Vite 多個 entry、`@vite`、`withoutVite` 以 Laravel Boost MCP `search-docs` 查證；套件版本以 `npm view` 查詢。
