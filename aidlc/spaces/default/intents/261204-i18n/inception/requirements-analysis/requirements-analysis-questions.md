# Requirements Analysis：問題
> Intent：`261204-i18n`（I18N，精簡路線，加速模式 D-26：Kiro 代為決定）
> Laravel 12 文件：`lang` 目錄與 `lang:publish`、`App::setLocale`、`appendToGroup`、回應附加 cookie 以 Boost MCP `search-docs` 查詢（2026-12-04）

## Q1. [Product] 支援哪些語言、預設哪個
A. `en`（預設）與 `zh_TW`；不依瀏覽器的 `Accept-Language` 自動切換，第一次進站一律英文（建議，依 D-14「預設英文，可切中文」）
B. 依 `Accept-Language` 自動選
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q2. [Developer] 語言選擇存在哪裡
A. 一年效期的 `locale` cookie（Laravel 預設會加密），由 `SetLocale` middleware 讀取；session 過期後仍記得（建議）
B. 存在 session（預設 120 分鐘後忘記）
C. 網址前綴 `/en/...`、`/zh-TW/...`
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q3. [Developer] 如何切換
A. `POST /locale`（名稱 `locale.update`，經 CSRF 與 `throttle:ritual`），欄位 `locale` 只接受 `en`、`zh_TW`；JSON 請求回 `{locale}`，一般表單請求導回上一頁。頁面上放不需 JS 的切換表單（建議）
B. `GET /?lang=zh_TW`
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q4. [Developer] JSON 端點要不要翻譯
A. 不翻譯。`/ritual/*` 與 `/ritual/fortune` 只回語言中立的資料（`outcome: "sheng"`、籤詩同時含中英）；介面文案由 Blade 依目前語言放進頁面的 `<script type="application/json" id="ui-strings">`，前端（ritual-ui-flow）用 key 查（建議：API 回應不受 cookie 影響，HTTP-REQ-005 的 PBT 照樣成立）
B. 端點依語言回傳翻好的文字
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q5. [Product] 文案範圍
A. 本 spec 建立整套介面文案（首頁、默想、抽籤、擲筊四種結果與說明、用完次數、籤詩區塊、分享），文字取自已核准的原型與 Q25；首頁與分享頁立即改用翻譯檔，其他畫面由 ritual-ui-flow 使用（建議）
B. 只翻首頁與分享頁
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q6. [Product] 分享頁在中文模式的排版
A. 中文模式：解籤在前，英譯與英文解釋收在原生 `<details>`（「看英文翻譯」）；英文模式維持現狀（英譯、英文解釋、中文解籤）。原詩永遠是中文並標 `lang="zh-Hant"`（建議，符合「中文原詩旁有按鈕展開英文翻譯與解釋」）
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## 不在本 spec

- Laravel 內建驗證訊息（例如姓名超過 40 字的 422）不翻譯；前端用自己的文案顯示錯誤。
- 籤詩內容本身的翻譯已在 poem-content 完成。
