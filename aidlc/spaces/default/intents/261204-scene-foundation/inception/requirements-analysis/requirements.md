# Requirements Document：scene-foundation

> AI-DLC intent：`aidlc/spaces/default/intents/261204-scene-foundation/`（正本：`inception/requirements-analysis/requirements.md`，與本檔內容相同）
> 依據：D-19、D-20、ritual-rules「永遠不要 1」；Q1–Q7（Kiro 代為決定）
> 測試：`tests/Feature/Scene/SceneFoundationTest.php`、`tests/Feature/Scene/SceneModulesTest.php`（含 SCENE-REQ-005、SCENE-REQ-006 的 property-based test，經 `tests/js/harness.mjs` 執行 JS 模組）

## Introduction

建立 three.js 的 3D 舞台，讓之後的籤筒、筊杯、籤詩櫃動畫（spec 14–16）放進同一個場景。舞台只負責顯示；動畫永遠先拿到伺服器的結果再播放，前端不產生任何隨機數。

## Requirements

### Requirement 1：套件與建置

#### Acceptance Criteria

1. `SCENE-REQ-001` THE 專案 SHALL 以 npm 安裝 `three`（鎖定 `0.187.0`，`package-lock.json` 同版本）與 `alpinejs`，並由 Vite 打包；`resources/views/` 與 `resources/js/` SHALL NOT 從 CDN 載入程式（不得出現 `cdn.jsdelivr.net`、`unpkg.com`、`esm.sh`、`cdnjs`）。
2. `SCENE-REQ-002` THE Vite 設定 SHALL 包含 `resources/js/stage.js` entry，並把 `three` 拆成獨立 chunk。

### Requirement 2：舞台

#### Acceptance Criteria

1. `SCENE-REQ-003` WHEN 首頁載入且瀏覽器支援 WebGL, THE 舞台 SHALL 在標題後方的全螢幕 canvas 顯示場景（背景、霧、環境光、主光、燭光、地板、筊杯落點的紅色地墊），第一幀畫完後 SHALL 在 canvas 加上 `data-stage-ready="true"`。
2. `SCENE-REQ-004` IF 瀏覽器不支援 WebGL, THEN THE 頁面 SHALL 隱藏 canvas，顯示目前語言的提示（`ui.scene.no_webgl`），其他內容照常可用。
3. `SCENE-REQ-005` FOR ANY tween 組合（長度與延遲 ≥ 0）與任意每幀時間間隔序列, THE tween 排程 SHALL 只以 0 到 1 之間、遞增的進度呼叫每個 tween，最後一次進度恰好是 1，且每個 tween 只完成一次；累計時間達到「延遲 + 長度」時 SHALL 已完成。每幀時間間隔 SHALL 限制在 0 到 0.05 秒。
4. `SCENE-REQ-006` FOR ANY 畫面長寬比（0.3 到 3）, THE 相機視角 SHALL 保持注視點與方向不變，且與注視點的距離不小於原本設定；長寬比小於 1.3（直式螢幕）時 SHALL 依比例拉遠。
5. `SCENE-REQ-007` WHILE 系統設定為「減少動態效果」, THE 每個 tween SHALL 在下一幀直接完成（進度 1），燭光 SHALL 不閃爍。
6. `SCENE-REQ-008` WHEN 視窗大小改變, THE 舞台 SHALL 更新 renderer 大小與相機長寬比，並套用 SCENE-REQ-006 的視角；像素比 SHALL 不超過 2。

### Requirement 3：前端不產生隨機數

#### Acceptance Criteria

1. `SCENE-REQ-009` THE `resources/js/` 的程式 SHALL NOT 呼叫 `Math.random()` 或 `crypto.getRandomValues()`。

### Requirement 4：給後續 spec 的介面

#### Acceptance Criteria

1. `SCENE-REQ-010` THE `createStage()` SHALL 提供 `add`、`tween`、`sleep`、`moveCamera`、`onFrame`、`materials`、`dispose`，且 three.js 物件 SHALL NOT 放進 Alpine 的 reactive 資料（避免 Proxy 包住 three.js 物件）。
