# Requirements Document：block-toss-animation

> AI-DLC intent：`aidlc/spaces/default/intents/261204-block-toss-animation/`（正本：`inception/requirements-analysis/requirements.md`，與本檔內容相同）
> 依據：intent backlog #15、ritual-rules「永遠不要 1」、SCENE-REQ-007、SCENE-REQ-009；Q1–Q8（Kiro 代為決定）
> 測試：`tests/Feature/Scene/BlockTossTest.php`（含 TOSS-REQ-003 到 TOSS-REQ-006 的 property-based test，經 `tests/js/harness.mjs` 執行 JS 模組）

## Introduction

在 scene-foundation 的舞台上加入兩片筊杯。前端拿到伺服器 `POST /ritual/throw` 回傳的 `throw`（`left`、`right`、`outcome`）後，播放擲筊動畫：兩片筊從鏡頭前方拋高、在空中翻轉、落在紅色地墊上彈跳搖晃，最後每片停在伺服器給定的面（`flat` 平面朝上、`round` 凸面朝上、`standing` 立起）。動畫不決定結果，也不使用隨機數；落點與翻轉的變化由伺服器結果與擲筊序號經 `hash01()` 算出。結果文字與按鈕不在本 spec 範圍（spec 17 ritual-ui-flow）。

名詞：「凸面方向」指筊杯模型的局部 +Y 軸（凸面朝外的方向）在世界座標的單位向量；「地墊」指 `set.js` 的 `throw-mat`（圓心 (0, 0.002, 0.6)、半徑 1.9 的水平圓）；「擲筊序號」指這個頁面播放過的擲筊次數（第一次為 0）。

## Requirements

### Requirement 1：動畫只播放伺服器的結果

#### Acceptance Criteria

1. `TOSS-REQ-001` WHEN 動畫收到伺服器回傳的 `throw`, THE 動畫 SHALL 讓左片落成 `left`、右片落成 `right`；IF `left` 或 `right` 不是 `flat`、`round`、`standing` 之一，或 `outcome` 不是 `sheng`、`xiao`、`yin`、`li` 之一，或 `outcome` 不等於由 `left`、`right` 判定的結果, THEN THE 動畫 SHALL 拒絕播放並保持原狀。
2. `TOSS-REQ-002` THE 前端判定兩片組合的函式 SHALL 對 3 × 3 種 `left`、`right` 組合與伺服器 `App\Domain\Ritual\ThrowOutcome::classify()` 的結果完全一致，且前端使用的面名稱 SHALL 與 `App\Domain\Ritual\BlockFace` 的值完全一致。

### Requirement 2：停在伺服器給定的面

#### Acceptance Criteria

1. `TOSS-REQ-003` FOR ANY 合法的 `throw` 與擲筊序號, THE 動畫最後一幀（進度 1）SHALL 讓每片筊的凸面方向 y 分量符合伺服器的面：`round` ≥ 0.99、`flat` ≤ −0.99、`standing` 絕對值 ≤ 0.05；而且從最後姿勢讀回的面 SHALL 等於伺服器的面。
2. `TOSS-REQ-004` FOR ANY 合法的 `throw` 與擲筊序號, THE 最後一幀 SHALL 讓左片中心 x ≤ −0.6、右片中心 x ≥ 0.6；每片中心到地墊圓心的水平距離加上半長 0.62 SHALL ≤ 1.85（整片在地墊內）；兩片中心的水平距離 SHALL ≥ 1.3（不重疊）；每片筊形狀的最低點 SHALL 在地墊表面上方 0 到 0.01 之間（貼在地墊上，誤差 0.005）。

### Requirement 3：拋高與落地

#### Acceptance Criteria

1. `TOSS-REQ-005` FOR ANY 合法的 `throw`、擲筊序號與 0 到 1 之間的任意進度, THE 每片筊的姿勢 SHALL 只由 `throw`、擲筊序號與進度決定（同樣輸入得到完全相同的結果）；所有數值 SHALL 是有限數，表示旋轉的四元數長度與 1 的差 SHALL ≤ 1e-6；筊形狀的最低點 SHALL 不低於地墊表面 0.005 以上（任何一幀都不陷進地墊）。
2. `TOSS-REQ-006` FOR ANY 合法的 `throw` 與擲筊序號, THE 每片筊的拋物線頂點高度 SHALL 在 2.3 到 2.7 之間、空中翻轉 SHALL 為 3 或 4 整圈，以 1/200 進度取樣時中心最高點 SHALL ≥ 2.2；而且每一幀的筊中心投影到擲筊視角（`views.js` 的 `throw`，經 `fitView()`，視角 42°，畫面比例 16:9 與 9:16）SHALL 落在畫面座標 −0.9 到 0.9 之內（拋高但不出畫面）。
3. `TOSS-REQ-007` FOR 3 × 3 種合法組合中的每一種, THE 擲筊序號 0 到 19 的 20 個計畫 SHALL 兩兩有不同的落點（同樣的結果連擲兩次，畫面不同）；IF 擲筊序號不是非負整數, THEN THE 計畫函式 SHALL 拒絕。
4. `TOSS-REQ-008` THE 擲筊段落長度 SHALL 對每個結果都相同（拋擲 2.5 秒，右片晚 0.07 秒出手）；WHILE 減少動態效果, THE 動畫 SHALL 在幾幀內直接到最後姿勢（沿用 SCENE-REQ-007），懸浮時 SHALL 不上下浮動。

### Requirement 4：介面

#### Acceptance Criteria

1. `TOSS-REQ-009` THE 動畫 SHALL 提供 `show()`（鏡頭到擲筊視角，兩片筊懸在鏡頭前方輕輕上下浮動）、`play(throw)`（落定時 resolve，回傳伺服器的面與從網格姿勢讀回的面）、`reset()`（回到懸浮，可以再擲）、`hide()`（隱藏）與目前段落 `phase`（`hidden`、`hover`、`tossing`、`rest`）；IF 不在 `hover` 時呼叫 `play()`, THEN THE 動畫 SHALL 拒絕播放。
2. `TOSS-REQ-010` WHERE 首頁有 `data-scene-debug`（`config('app.debug')` 為 true，沿用 SHAKE-REQ-009）, THE entry SHALL 把擲筊動畫掛在 `window.__oracle.toss`；沒有時 SHALL 不掛。
