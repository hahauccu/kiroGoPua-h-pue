# Design Document：ritual-http

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-ritual-http/construction/ritual-http/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/ritual-http/requirements.md`

## Overview

```
app/Http/Controllers/RitualController.php   show、start、draw、throw、leave；只用 Ritual + RitualSession
app/Http/Resources/RitualStateResource.php  HTTP-REQ-003 的 JSON 形狀
app/Providers/AppServiceProvider.php        RateLimiter::for('ritual', Limit::perMinute(30)->by(ip))
bootstrap/app.php                           InvalidRitualAction → 409 JSON（含目前狀態）
routes/web.php                              Route::prefix('ritual')->middleware('throttle:ritual')
```

- 控制器方法不注入 `Request`；HTTP-REQ-006 以 arch test 檢查 `RitualController` 不使用 `Illuminate\Http\Request`、`request()`、`input()`。
- HTTP-REQ-005 的 PBT：綁定同一個 seed 的 `SeededRandomSource`，同一串動作跑兩次，一次附上隨機產生的偽造欄位（body、query、header），比對每一步的回應 JSON 完全相同。
- HTTP-REQ-008：路由屬於 `web` 群組、群組含 `ValidateCsrfToken`；另以覆寫 `runningUnitTests()` 的子類別直接執行中介層，確認沒有 token 會丟 `TokenMismatchException`、有 token 會通過。
