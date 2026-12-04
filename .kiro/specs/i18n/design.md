# Design Document：i18n

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-i18n/construction/i18n/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/i18n/requirements.md`

## Overview

```
config/app.php                              'supported_locales' => ['en', 'zh_TW']（預設 locale 維持 en）
lang/en/ui.php、lang/zh_TW/ui.php           介面文案（取自原型 T 物件與 Q25；原型專用的 demo、sample 字串不搬）
app/Http/Middleware/SetLocale.php           讀 locale cookie；在清單內才採用，否則用清單第一個（en）。不用 config("app.locale")：App::setLocale 會改寫它（I18N-REQ-004 的 PBT 找到）
bootstrap/app.php                           appendToGroup('web', SetLocale::class)（在 EncryptCookies 之後，讀到的是解密後的值）
app/Http/Requests/UpdateLocaleRequest.php   locale：required、string、Rule::in(supported_locales)
app/Http/Controllers/LocaleController.php   update：附上一年效期 cookie；JSON 回 {locale}，否則 back()
resources/views/partials/locale-switch.blade.php   不需 JS 的切換表單（@csrf）
resources/views/partials/ui-strings.blade.php      <script type="application/json" id="ui-strings">@json(trans('ui'))</script>
resources/views/home.blade.php、readings/show.blade.php   改用 __('ui.…')
routes/web.php                              POST /locale（locale.update，throttle:ritual）
```

- placeholder 一律用 `:number`、`:draw`、`:max`、`:name`；兩種語言用同一組，I18N-REQ-005 會比對。
- I18N-REQ-004 的 PBT：隨機產生 cookie 值（支援的語言、大小寫變化、`zh-TW`、`../en`、空字串、長字串、隨機位元組），請求首頁，`<html lang>` 只能是 `en` 或 `zh-TW`，且只有完全等於 `zh_TW` 時是中文。
- I18N-REQ-008 的 PBT：同一個 seed 與動作序列各跑一次 `en`、`zh_TW` cookie，逐一比對每個回應的狀態碼與 JSON。
- I18N-REQ-007：在 `lang/en/`、`resources/views/`、`resources/js/` 搜尋 `\bGod\b`（區分大小寫，"gods" 不會中）。
- 更新 ritual-rules「永遠不要 5」的「擋下它的」為實際測試。
