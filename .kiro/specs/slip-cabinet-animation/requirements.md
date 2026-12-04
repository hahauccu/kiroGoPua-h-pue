# Requirements Document：slip-cabinet-animation

> AI-DLC intent：`aidlc/spaces/default/intents/261204-slip-cabinet-animation/`（正本：`inception/requirements-analysis/requirements.md`，與本檔內容相同）
> 依據：intent-backlog #16、使用者要求「櫃子有抽屜動畫、籤詩看起來像真的」、原型 v3、ritual-rules「永遠不要 1」、SCENE-REQ-007、SCENE-REQ-009；Q1–Q8（Kiro 代為決定）
> 測試：`tests/Feature/Scene/SlipCabinetTest.php`（含 CAB-REQ-005、CAB-REQ-006、CAB-REQ-007、CAB-REQ-008 的 property-based test，CAB-REQ-003、CAB-REQ-004 對 1–60 窮舉，經 `tests/js/harness.mjs` 執行 JS 模組）

## Introduction

在 scene-foundation 的舞台上加入 60 格籤詩櫃。聖筊確認後，前端拿到伺服器 `GET /ritual/fortune` 回傳的籤詩，播放取籤詩動畫：鏡頭移到籤詩櫃，對應籤號的抽屜發光、拉出，一張畫上伺服器籤詩內容的籤詩紙從抽屜升起，飛到鏡頭前正對鏡頭。動畫不決定籤號，也不帶任何詩文。HTML 的籤詩閱讀畫面不在本 spec（由 ritual-ui-flow 負責）。

## Requirements

### Requirement 1：動畫只播放伺服器的籤詩

#### Acceptance Criteria

1. `CAB-REQ-001` WHEN 動畫收到伺服器 `GET /ritual/fortune` 回傳的 JSON, THE 動畫 SHALL 拉出 `number` 對應的抽屜；IF `number` 不是 1–60 的整數、`label` 不是 1–5 字的字串、`ganzhi` 不是 1–2 字的字串、`lines` 不是 4 個 1–7 字的字串、或 `grade` 既不是 `null` 也不是 `zh` 為 1–2 字字串的物件（字數以 Unicode 字元計）, THEN THE 動畫 SHALL 拒絕播放（Promise reject），且段落、抽屜與籤詩紙保持原狀。
2. `CAB-REQ-002` THE 籤詩紙 SHALL 只畫出伺服器 JSON 的 `label`、`ganzhi`、`lines` 4 句與 `grade.zh`（`grade` 為 `null` 時等級框留空），加上固定的套名「六十甲子籤」與印章「靈籤」；`resources/js/` SHALL 不包含 `resources/poems/liushi-jiazi.json` 中任何一句詩。

### Requirement 2：籤詩櫃與抽屜編號

#### Acceptance Criteria

1. `CAB-REQ-003` THE 籤詩櫃 SHALL 有 10 欄 × 6 列共 60 個抽屜；FOR ANY 籤號 1–60, THE 格位 SHALL 為右數第 `(n − 1) mod 10` 欄、上數第 `floor((n − 1) / 10)` 列（1 號在右上角）；60 個籤號 SHALL 對到 60 個不同的格位，且每個抽屜中心都在櫃子正面範圍內。
2. `CAB-REQ-004` THE 抽屜面上的編號 SHALL 與伺服器 `App\Domain\Ritual\Stick::numeral()` 對 1–60 完全一致（例如 27 號為「二十七」）。

### Requirement 3：抽屜與籤詩紙的動作

#### Acceptance Criteria

1. `CAB-REQ-005` FOR ANY 籤號與任意切分的動畫進度序列（0 到 1，遞增）, THE 只有該籤號的抽屜 SHALL 發光與拉出；它的拉出距離 SHALL 不遞減、一直在 0 到 0.3 之間，最後等於 0.3；其他 59 個抽屜的拉出距離與發光強度 SHALL 一直為 0。
2. `CAB-REQ-006` FOR ANY 籤號與任意切分的動畫進度序列, THE 籤詩紙每幀的位置、朝向（正面法向量與上方向量）與縮放 SHALL 都是有限數，法向量與上方向量 SHALL 是互相垂直的單位向量；籤詩紙中心 SHALL 一直在櫃子正面之前；籤詩紙 SHALL 從該籤號的抽屜內出發，最後停在 `slip` 視角鏡頭前的固定姿勢（每個籤號相同），正面朝向鏡頭。
3. `CAB-REQ-007` FOR ANY 籤號與進度序列, THE 抽屜與籤詩紙的每幀姿勢 SHALL 只由籤號與進度決定（同樣輸入得到完全相同的結果）。
4. `CAB-REQ-008` FOR ANY 符合 CAB-REQ-001 的籤詩 JSON 以及 60 首真實籤詩（`PoemResource` 的輸出）, THE 籤詩紙排版 SHALL 把每個字放在 600 × 1180 的紙面內、任兩個字的方框不重疊，且排出的文字依序為 `label`、`ganzhi`、4 句詩、`grade.zh`（有的話）、「六十甲子籤」、「靈籤」。
5. `CAB-REQ-009` THE 動畫段落（移到櫃前、抽屜發光、拉出、籤詩升起、飛到鏡頭前）的長度 SHALL 對每個籤號都相同；WHILE 減少動態效果, THE 動畫 SHALL 在幾幀內直接到最後的姿勢（沿用 SCENE-REQ-007）。

### Requirement 4：位置與視角

#### Acceptance Criteria

1. `CAB-REQ-010` THE 籤詩櫃（含底座）在地面上的範圍 SHALL 與紅色地墊（圓心 (0, 0.6)、半徑 1.9）和籤筒（圓心 (0, −0.9)、半徑 0.5）至少相距 0.3。
2. `CAB-REQ-011` WHERE 畫面比例為 16:9 或 9:16（垂直視角 42°，經 `fitView()`）, THE `cabinet` 視角 SHALL 看得到全部 60 個抽屜面；THE `slip` 視角 SHALL 讓最後姿勢的籤詩紙整張落在畫面內，且籤詩紙中心在視線上。

### Requirement 5：介面與開發檢查

#### Acceptance Criteria

1. `CAB-REQ-012` THE 動畫 SHALL 提供 `play(fortune)`（籤詩紙停在鏡頭前時 resolve）、`reset()`（關上抽屜、收起籤詩紙、回到 `idle`）與目前段落 `phase`；IF 播放中呼叫 `play()` 或 `reset()`, THEN THE 動畫 SHALL 拋出錯誤；`reset()` 之後 SHALL 能再播放其他籤號。
2. `CAB-REQ-013` WHERE `config('app.debug')` 為 true, THE entry SHALL 把籤詩櫃動畫掛在 `window.__oracle.cabinet`；為 false 時 SHALL 不掛（沿用 SHAKE-REQ-009 的 `data-scene-debug`）。
