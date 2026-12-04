# Requirements Document：stick-shake-animation

> AI-DLC intent：`aidlc/spaces/default/intents/261204-stick-shake-animation/`（正本：`inception/requirements-analysis/requirements.md`，與本檔內容相同）
> 依據：D-20、ritual-rules「永遠不要 1」、SCENE-REQ-009；Q1–Q6（Kiro 代為決定）
> 測試：`tests/Feature/Scene/StickShakeTest.php`（含 SHAKE-REQ-003、SHAKE-REQ-004 的 property-based test，經 `tests/js/harness.mjs` 執行 JS 模組）

## Introduction

在 scene-foundation 的舞台上加入籤筒與有編號的籤。前端拿到伺服器抽出的籤號後，播放搖籤動畫：籤筒舉起搖晃，抽中的那支籤滑出、落地，再朝鏡頭展示籤號。動畫不決定籤號，也不使用隨機數。

## Requirements

### Requirement 1：動畫只播放伺服器的籤號

#### Acceptance Criteria

1. `SHAKE-REQ-001` WHEN 動畫收到伺服器 `/ritual/draw` 回傳的 `stick`（`number`、`label`）, THE 掉出來的籤 SHALL 畫上該 `label`；IF `number` 不是 1–60 的整數或 `label` 不是字串, THEN THE 動畫 SHALL 拒絕播放並保持原狀。
2. `SHAKE-REQ-002` FOR ANY 籤號 1–60, THE 動畫計畫 SHALL 讓籤筒露出 36 支籤，編號兩兩不同、都在 1–60，只有抽中的那支等於該籤號；同一個籤號 SHALL 每次得到相同的計畫。

### Requirement 2：搖晃

#### Acceptance Criteria

1. `SHAKE-REQ-003` FOR ANY 籤號與任意切分的動畫進度序列（0 到 1，遞增）, THE 抽中的籤滑出長度 SHALL 不遞減且最後至少 1.05；其他籤的滑出長度 SHALL 一直在 0 到 0.2 之間；結束時抽中的籤 SHALL 是唯一滑出超過 0.2 的籤。
2. `SHAKE-REQ-004` FOR ANY 籤號, THE 搖晃的每幀姿勢 SHALL 只由籤號與進度決定（同樣輸入得到完全相同的結果），所有數值 SHALL 是有限數。
3. `SHAKE-REQ-005` THE 動畫段落（轉正、舉起、搖晃、落地、展示）的長度 SHALL 對每個籤號都相同；WHILE 減少動態效果, THE 動畫 SHALL 在幾幀內直接到展示的姿勢（沿用 SCENE-REQ-007）。

### Requirement 3：籤的編號與閒置

#### Acceptance Criteria

1. `SHAKE-REQ-006` THE 前端畫在籤上的編號 SHALL 與伺服器 `App\Domain\Ritual\Stick::label()` 對 1–60 完全一致。
2. `SHAKE-REQ-007` WHILE 鏡頭在首頁視角且沒有在播放動畫, THE 籤筒 SHALL 緩慢旋轉；減少動態效果時 SHALL 不旋轉。
3. `SHAKE-REQ-008` THE 動畫 SHALL 提供 `play(stick)`（展示完成時 resolve，回傳畫出的籤號）、`reset()`（籤放回籤筒）與目前段落 `phase`；`reset()` 之後 SHALL 能再播放。

### Requirement 4：開發檢查

#### Acceptance Criteria

1. `SHAKE-REQ-009` WHERE `config('app.debug')` 為 true, THE 首頁 SHALL 加上 `data-scene-debug`，entry 才把舞台與搖籤動畫掛在 `window.__oracle`；為 false 時 SHALL 不加，也不掛。
