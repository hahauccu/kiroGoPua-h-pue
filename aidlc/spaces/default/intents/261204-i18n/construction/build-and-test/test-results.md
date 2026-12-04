# Test Results：i18n

整套 285 passed（8,350 assertions）；lint、analyse（Larastan level 6）、`npm run build` 通過。本 spec 新增 26 個測試。

| 需求 | 測試 | 結果 |
|---|---|---|
| I18N-REQ-001 | 沒有 cookie、帶 `Accept-Language: zh-TW`：`<html lang="en">`、英文文案 | 通過 |
| I18N-REQ-002 | JSON 切換回 `{locale}`、cookie 效期約一年、之後頁面為 `zh-TW`；表單請求導回原頁 | 通過 |
| I18N-REQ-003 | `zh-TW`、`ZH_TW`、`fr`、空字串、`../en`、陣列、數字：422 且沒有 cookie | 通過 |
| I18N-REQ-004 | PBT 150 組：加密或未加密 cookie、易混淆值與隨機字串；語言只會是 en 或 zh-TW，只有加密的 `zh_TW` 會切成中文 | 通過 |
| I18N-REQ-005 | 兩個翻譯檔 key 相同（46 個）、值非空、`:placeholder` 相同 | 通過 |
| I18N-REQ-006 | 四種結果標題逐字比對 ritual-rules 表格；標題與說明比對 Q25；用完次數文案含「今日緣分未到」「建議明天再來」 | 通過 |
| I18N-REQ-007 | `lang/en/`、`resources/views/`、`resources/js/` 沒有 `\bGod\b`；正反例 5 組確認檢查本身有效 | 通過 |
| I18N-REQ-008 | PBT 60 組：同一個 seed 與動作序列在 en、zh_TW 下，每個 `/ritual/*`、`/ritual/fortune` 回應的狀態碼與 JSON 相同；並確認 cookie 真的生效 | 通過 |
| I18N-REQ-009 | `#ui-strings` 等於目前語言的翻譯檔；含 `</script>` 的字串不會提早結束 script | 通過 |
| I18N-REQ-010 | 首頁與分享頁有 CSRF 切換表單；中文分享頁解籤在前、英文在 `<details>`；原詩 `lang="zh-Hant"` | 通過 |
| I18N-REQ-011 | `locale.update`、POST、web 群組、`throttle:ritual` | 通過 |

## PBT 找到的真實問題

I18N-REQ-004 的 PBT 第一次執行就在第 48 組失敗：先送一次 `zh_TW`，再送無效的 `" zh_TW"`，頁面仍是中文。原因是 `App::setLocale()` 會改寫 `config('app.locale')`，而 `SetLocale` 原本拿它當預設值，同一個程序的下一個請求就沿用了上一位訪客的語言。php-fpm 每個請求重新開始所以不會發生，但長駐程序（測試、Octane）會。改成以 `supported_locales` 的第一個（`en`）為預設，並把這點寫進 I18N-REQ-004。

## 刻意植入錯誤的檢查

- 讓 `SetLocale` 不分大小寫並去空白（接受 `ZH_TW`、`" zh_TW"`）：I18N-REQ-004 的 PBT 在第 9 組失敗。
- 讓 `RitualStateResource` 多回傳翻好的結果標題：I18N-REQ-008 的 PBT 在第 3 組失敗。

兩者都已還原。

## Hook 與 MCP

- spec-test-skeleton（H3）建立需求時產生 11 個 pending 測試；全部覆蓋後再存一次需求，H3 刪除 `I18nPendingTest.php`。
- php-quality hook 在每次存 PHP 檔時跑 Pint 與相關測試（開發中存 `LocaleTest.php` 時回報 1 個失敗，當時測試與 `SetLocale` 都還沒修好；修正後存 `SetLocale.php` 時通過）。提交前手動跑 Pint，修正了 `TranslationCatalogTest.php` 的引號與運算子空白。
- `lang` 目錄、`App::setLocale`、`appendToGroup`、回應附加 cookie 的寫法以 Laravel Boost MCP `search-docs` 查證。
