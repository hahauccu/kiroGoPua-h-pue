# Code Generation Plan：fortune-reveal

## 做法

```
app/Domain/Poems/PoemNotAvailable.php      DomainException（籤詩未發布）
app/Http/Resources/PoemResource.php        REVL-REQ-002 的 JSON 形狀
app/Http/Controllers/RitualController.php  fortune()：revealableStick() 為 null → InvalidRitualAction（409）；
                                           未發布 → PoemNotAvailable（404）；回應 no-store
bootstrap/app.php                          PoemNotAvailable → 404 JSON
routes/web.php                             GET /ritual/fortune（ritual.fortune）
```

PBT（REVL-REQ-005）：任意 HTTP 操作序列，每一步之後請求 `/ritual/fortune`，200 ⇔ `phase = confirmed`，且 `number` 等於狀態中的籤號；409 時回應不含 `lines`、`explanation`。

## 步驟

- [ ] 1. PoemResource、PoemNotAvailable、fortune 端點與路由
  - _Requirements: REVL-REQ-001, REVL-REQ-002, REVL-REQ-003, REVL-REQ-004, REVL-REQ-006, REVL-REQ-007, REVL-REQ-008_
- [ ] 2. 測試（範例與 PBT）
  - _Requirements: REVL-REQ-001, REVL-REQ-002, REVL-REQ-003, REVL-REQ-004, REVL-REQ-005, REVL-REQ-006, REVL-REQ-007, REVL-REQ-008_
- [ ] 3. 全部檢查
  - _Requirements: 全部_
