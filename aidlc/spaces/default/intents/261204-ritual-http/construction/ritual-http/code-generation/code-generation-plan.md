# Code Generation Plan：ritual-http

## 做法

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

## 步驟

- [ ] 1. RitualStateResource、RitualController、路由與頻率限制
  - _Requirements: HTTP-REQ-001, HTTP-REQ-002, HTTP-REQ-003, HTTP-REQ-004, HTTP-REQ-006, HTTP-REQ-009, HTTP-REQ-010_
- [ ] 2. 409 錯誤處理
  - _Requirements: HTTP-REQ-007_
- [ ] 3. 測試：端點、PBT（不採信前端）、CSRF、429、arch
  - _Requirements: HTTP-REQ-001, HTTP-REQ-002, HTTP-REQ-003, HTTP-REQ-004, HTTP-REQ-005, HTTP-REQ-006, HTTP-REQ-007, HTTP-REQ-008, HTTP-REQ-009, HTTP-REQ-010_
- [ ] 4. 全部檢查
  - _Requirements: 全部_
