# Test Results：stick-shake-animation

整套 311 passed（另有 58 個 todo，是 spec 15、16、18、19 剛寫好需求時由 H3 產生的 pending 測試）；lint、analyse（Larastan level 6）、`npm run build` 通過。本 spec 新增 7 個測試（含 dataset 共 8 項）。

| 需求 | 測試 | 結果 |
|---|---|---|
| SHAKE-REQ-001 | `isValidStick` 對 10 種輸入（合法 3 種；0、61、2.5、字串 `"3"`、缺 label、空 label、null）；`play()` 先驗證再以伺服器的 `label` 排籤 | 通過 |
| SHAKE-REQ-002 | 1–60 窮舉：36 支、編號兩兩不同、只有抽中位置等於籤號、同籤號計畫相同 | 通過 |
| SHAKE-REQ-003、004 | PBT 15 批 × 10 組：任意籤號與 1–300 段遞增進度；抽中籤滑出不遞減、最後 ≥ 1.05；其他籤在 0–0.2；結束時只有抽中籤超過 0.2；全部有限；重跑完全相同 | 通過 |
| SHAKE-REQ-005 | 段落 gather、lift、shake、drop、present 合計 7.93 秒；只透過 `stage.tween()`／`moveCamera()` 動畫，不用 `requestAnimationFrame`、`setTimeout` | 通過 |
| SHAKE-REQ-006 | Node 的 `stickLabel(1–60)` 與 PHP `Stick::label()` 逐一相同 | 通過 |
| SHAKE-REQ-007、008 | 閒置旋轉條件（首頁、未播放、非減少動態效果）；`play`／`reset`／`phase`；播放中不能 reset | 通過 |
| SHAKE-REQ-009 | `APP_DEBUG=true` 時首頁有 `data-scene-debug`，false 時沒有；entry 只在有該屬性時掛 `window.__oracle` | 通過 |

## 刻意植入錯誤的檢查

- 其他籤的編號不排除抽中籤號（可能出現兩支同號）：SHAKE-REQ-002 失敗。
- 抽中籤的滑出長度不取前一幀的最大值：SHAKE-REQ-003 的 PBT 在第 1 組失敗（chosen stick never slides back）。
- 搖晃時的小幅彈跳改用 `Math.random()`：SHAKE-REQ-004 的 PBT 在第 1 組失敗（重跑結果不同），SCENE-REQ-009 也失敗。

三者都已還原（用備份檔逐字比對確認）。

## 畫面確認（puppeteer + headless Chrome，`npm run build` 後 `php artisan serve`）

腳本以 axios 真的呼叫 `POST /ritual/start`、`POST /ritual/draw`，把伺服器回傳的 `stick` 交給 `window.__oracle.draw.play()`。

| 執行 | 伺服器籤號 | 畫面 |
|---|---|---|
| 一般 | 52（壬午，第五十二首） | 搖晃：籤筒舉起傾斜、籤各自抖動；落地：一支籤滑出落向地墊、籤筒放下；展示：鏡頭特寫「第五十二首」。`play()` 回傳 `{number: 52, shown: 52}` |
| 減少動態效果 | 41（庚申，第四十一首） | 幾幀內直接到展示姿勢，回傳 `{number: 41, shown: 41}` |

console 沒有錯誤。觀察到的問題留給 ritual-ui-flow（spec 17）：首頁標題與語言切換目前疊在動畫上方，儀式進行時應隱藏。

## Hook

- spec-test-skeleton（H3）建立需求時產生 9 個 pending 測試；全部覆蓋後再存一次需求，H3 刪除 `StickShakeAnimationPendingTest.php`。
- php-quality hook 在存 PHP 測試檔時跑 Pint 與相關測試。
