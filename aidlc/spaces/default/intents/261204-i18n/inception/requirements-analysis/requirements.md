# Requirements Document：i18n

> AI-DLC intent：`aidlc/spaces/default/intents/261204-i18n/`（正本：`inception/requirements-analysis/requirements.md`，與本檔內容相同）
> 依據：D-10、D-14、ritual-rules「文案」與「永遠不要 5」、intent-capture Q25；Q1–Q6（Kiro 代為決定）
> 測試：`tests/Feature/I18n/LocaleTest.php`（含 I18N-REQ-004、I18N-REQ-008 的 property-based test）、`tests/Unit/I18n/TranslationCatalogTest.php`

## Introduction

網站預設英文，可切換成繁體中文，並記住使用者的選擇。介面文案放在 `lang/en/ui.php` 與 `lang/zh_TW/ui.php`。語言只影響頁面文字；儀式的 JSON 端點不受語言影響，結果仍只由伺服器產生。

## Requirements

### Requirement 1：預設語言與切換

#### Acceptance Criteria

1. `I18N-REQ-001` WHEN 請求沒有 `locale` cookie, THE 系統 SHALL 以英文（`en`）顯示頁面並輸出 `<html lang="en">`；`Accept-Language` 標頭 SHALL NOT 改變預設語言。
2. `I18N-REQ-002` WHEN 使用者以 POST 請求 `/locale` 並送出 `en` 或 `zh_TW`, THE 系統 SHALL 把選擇存進一年效期的 `locale` cookie，之後的頁面以該語言顯示；JSON 請求 SHALL 回 `{"locale": …}`，一般表單請求 SHALL 導回上一頁。
3. `I18N-REQ-003` IF 送出的語言不在支援清單（`config('app.supported_locales')`）, THEN THE 系統 SHALL 回 422，且不設定 cookie。
4. `I18N-REQ-004` FOR ANY `locale` cookie 的值, THE 系統採用的語言 SHALL 是支援清單中的一個；不在清單時 SHALL 使用清單的第一個語言（英文），且不受同一個程序先前請求的語言影響。

### Requirement 2：翻譯檔

#### Acceptance Criteria

1. `I18N-REQ-005` THE `en` 與 `zh_TW` 的 `ui` 翻譯檔 SHALL 有完全相同的 key 集合，每個值都是非空字串，同一個 key 的 `:placeholder` 集合 SHALL 相同。
2. `I18N-REQ-006` THE 擲筊四種結果的標題與說明、用完次數的文案 SHALL 與 ritual-rules「文案」一節及 intent-capture Q25 一致。
3. `I18N-REQ-007` THE 英文文案（`lang/en/`、`resources/views/`、`resources/js/`）SHALL NOT 以單數 "God" 指稱神明；主詞一律是 "The gods"。

### Requirement 3：語言與儀式資料分離

#### Acceptance Criteria

1. `I18N-REQ-008` FOR ANY 同一組亂數與動作序列, THE `/ritual/*` 與 `/ritual/fortune` 的 JSON 回應 SHALL 在 `en` 與 `zh_TW` 之下完全相同。
2. `I18N-REQ-009` THE 頁面 SHALL 以 `<script type="application/json" id="ui-strings">` 提供目前語言的完整 `ui` 文案給前端，內容經 JSON 跳脫（不會提早結束 `<script>`）。

### Requirement 4：頁面

#### Acceptance Criteria

1. `I18N-REQ-010` THE 首頁與分享頁 SHALL 使用翻譯檔的文字並提供不需 JavaScript 的語言切換表單；中文模式的分享頁 SHALL 先顯示中文解籤，英譯與英文解釋收在 `<details>` 中；原詩 SHALL 永遠以中文顯示並標示 `lang="zh-Hant"`。
2. `I18N-REQ-011` THE `/locale` 路由 SHALL 命名為 `locale.update`，屬於 web 群組（CSRF 檢查）並套用 `throttle:ritual`。
