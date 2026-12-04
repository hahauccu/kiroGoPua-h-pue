# Design Document：stick-shake-animation

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-stick-shake-animation/construction/stick-shake-animation/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/stick-shake-animation/requirements.md`

## Overview

```
resources/js/scene/hash.js          hash01(a, b)：整數雜湊 → [0, 1)；取代原型的 rand()（SCENE-REQ-009）
resources/js/scene/stickPlan.js     純函式：stickLabel(n)、planDraw(number)、createShake(plan)、TIMELINE；不 import three、不碰 DOM
resources/js/scene/stickCylinder.js 籤筒、籤的網格與 canvas 貼圖；createStickDraw(stage)：play(stick)、reset()、phase、閒置旋轉
resources/js/scene/views.js         加 stick 視角（展示籤號）
resources/js/stage.js               掛上搖籤動畫；data-scene-debug 時才設 window.__oracle
resources/views/home.blade.php      csrf-token meta；@if(config('app.debug')) data-scene-debug
tests/js/scene-probes.mjs           plans()、shakeRun()、labels()
```

- 籤位：沿用原型的黃金角螺旋 36 支；抽中的位置固定為最靠近鏡頭（z 最大）的那支。
- 其他 35 支的編號：1–60 去掉抽中籤號後的 59 個號碼，依 `hash01(number, 0)` 旋轉起點後取前 35 個。
- `createShake(plan).advance(u)`：由進度 u 算出時間 t = u × 3.8 秒與這一幀的 dt；每個搖晃週期開始時（3.1 Hz）其他籤各自往外滑 `0.045 × hash01`，之後每秒縮回 0.25，上限 0.2；抽中那支 `max(前一幀, 1.05 × u^1.7 + 0.02 × hash01)`，u = 1 時至少 1.05。
- SHAKE-REQ-003 PBT：Pest 產生籤號與 1–300 段的進度切分（遞增、最後為 1），一次交給 Node 跑 10 組。
- SHAKE-REQ-006：Node 輸出 1–60 的 `stickLabel`，Pest 與 `Stick::label()` 逐一比對。
- 畫面：puppeteer 開首頁，用 axios 真的呼叫 `/ritual/start`、`/ritual/draw`，把回傳的 `stick` 交給 `window.__oracle.draw.play()`，在搖晃、落地、展示三段截圖，並確認展示的籤號等於伺服器回傳。
