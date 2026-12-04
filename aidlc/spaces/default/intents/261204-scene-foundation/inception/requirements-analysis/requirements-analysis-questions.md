# Requirements Analysis：問題
> Intent：`261204-scene-foundation`（SCENE，精簡路線，加速模式 D-26：Kiro 代為決定）
> Laravel 12 文件：Vite 多個 entry point、`@vite`、`withoutVite` 以 Boost MCP `search-docs` 查詢（2026-12-04）
> 版本：`npm view` 查得 three 0.187.0（最新，與原型相同）、alpinejs 3.17.6

## Q1. [Developer] three.js 與 Alpine.js 的載入方式
A. 用 npm 安裝並由 Vite 打包（three 鎖定 `0.187.0`，與原型相同）；不從 CDN 載入，離線與評審環境都能用（建議，依 D-19）
B. 沿用原型的 jsDelivr import map
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q2. [Product] 本 spec 的範圍
A. 只做「舞台」：renderer、場景（背景、霧、環境光、主光、燭光、地板、筊杯落點的紅色地墊）、共用材質、相機視角與移動、tween 排程、畫面縮放、每幀回呼。籤筒、筊杯、籤詩櫃各由 spec 14–16 加入；畫面流程由 spec 17 接上（建議，一個 spec 一個機制）
B. 一次搬完整個原型
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q3. [Product] 舞台出現在哪裡
A. 首頁：全螢幕 canvas 在標題後方；spec 17 再把首頁變成完整儀式畫面（建議）
B. 新增 `/play` 頁
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q4. [Developer] 前端隨機數
A. `resources/js/` 完全不呼叫 `Math.random()` 或 `crypto.getRandomValues()`；之後動畫需要的外觀抖動用由伺服器結果決定的確定性函式（建議，依 ritual-rules「永遠不要 1」，並用測試擋下）
B. 外觀抖動可用 `Math.random()`
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q5. [Product] 減少動態效果與 WebGL 不支援
A. 系統設定「減少動態效果」時，所有 tween 在下一幀直接到終點、相機不移動動畫、燭光不閃；結果照樣顯示。瀏覽器不支援 WebGL 時隱藏 canvas，顯示翻譯過的提示，頁面其他部分照常（建議）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q6. [Developer] 前端程式怎麼測
A. 仍以 Pest 為唯一測試執行器：Pest 透過 `node` 執行 `tests/js/harness.mjs` 呼叫純函式模組（tween 排程、相機視角），由 Pest 產生 property-based test 的輸入；畫面以 puppeteer 截圖手動確認並記在 test-results（建議，符合「測試使用 Pest」，CI 不用新增步驟）
B. 另裝 Vitest
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q7. [Developer] 建置大小
A. three 拆成獨立 chunk（`manualChunks`），並把 Vite 的 chunk 警告門檻調到 800 kB，附註原因（建議）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）
