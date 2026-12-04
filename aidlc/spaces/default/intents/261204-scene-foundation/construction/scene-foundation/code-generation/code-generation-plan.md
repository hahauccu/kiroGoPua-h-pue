# Code Generation Plan：scene-foundation

## 做法

```
package.json                         three 0.187.0（鎖定）、alpinejs
vite.config.js                       input 加 resources/js/stage.js；manualChunks three；chunkSizeWarningLimit 800
resources/js/scene/tweens.js         純函式：createTweens({ reduced })、easeInOut、easeOut、clampDelta（不碰 DOM、不 import three）
resources/js/scene/views.js          純函式：VIEWS（home、draw、throw）、fitView(view, aspect)；用 {x,y,z} 陣列，不 import three
resources/js/scene/stage.js          createStage(canvas, { reducedMotion })：renderer、場景、燈光、地板、拜墊、材質、相機、resize、每幀迴圈
resources/js/stage.js                Vite entry：偵測 WebGL 與減少動態效果，Alpine.data('stage')，three.js 物件放在 closure，不放 reactive
resources/views/home.blade.php       canvas#stage（x-ref）、WebGL 不支援提示、標題在上層
lang/{en,zh_TW}/ui.php               scene.no_webgl
tests/js/harness.mjs                 讀 stdin JSON {module, fn, args}，輸出 JSON 結果（Pest 呼叫）
```

- 原型的程式搬進模組時，把 `Math.random()`（`rand()`）拿掉；本 spec 用不到隨機數。
- SCENE-REQ-005 的 PBT：Pest 產生 1–6 個 tween（長度 0–2 秒、延遲 0–1 秒）與 1–200 個每幀間隔（含負數、0、超過 0.05、很大的值），交給 harness 的 `simulate()` 一次跑完 200 組，回傳每個 tween 的進度序列與完成次數，由 Pest 檢查。
- SCENE-REQ-006 的 PBT：Pest 產生長寬比與三個視角，harness 回傳結果，由 Pest 檢查方向（單位向量差 < 1e-9）、距離與注視點。
- SCENE-REQ-009：Pest 掃描 `resources/js/`，並更新 ritual-rules「永遠不要 1」的「擋下它的」。
- BOOT-REQ-010 原本是「本 spec 不安裝 Alpine.js、three.js」；測試改成「只在 scene-foundation spec 存在時才安裝」。
- 畫面：`npm run build` 後以 `php artisan serve` 與 puppeteer 截圖首頁（有 WebGL 與停用 WebGL 各一張），結果記在 test-results。

## 步驟

- [ ] 1. 安裝套件、Vite 設定、BOOT-REQ-010 測試調整
  - _Requirements: SCENE-REQ-001, SCENE-REQ-002_
- [ ] 2. 純函式模組：tweens.js、views.js 與 JS harness
  - _Requirements: SCENE-REQ-005, SCENE-REQ-006, SCENE-REQ-007_
- [ ] 3. createStage 與 entry、首頁 canvas、WebGL 提示
  - _Requirements: SCENE-REQ-003, SCENE-REQ-004, SCENE-REQ-008, SCENE-REQ-010_
- [ ] 4. 測試（範例與 PBT）、ritual-rules 更新、截圖確認與全部檢查
  - _Requirements: 全部，含 SCENE-REQ-009_
