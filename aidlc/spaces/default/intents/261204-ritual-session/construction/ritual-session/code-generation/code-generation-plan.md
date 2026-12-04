# Code Generation Plan：ritual-session

## 做法

```
app/Domain/Ritual/
  RitualPhase.php          enum：idle, meditating, awaiting_throw, failed, confirmed, exhausted
  RitualState.php          final readonly：phase、draws、stick、lastThrow、confirmedAt
                           start()、withDraw(Stick)、withThrow(BlockThrow, now)、leave()、revealableStick()
                           canDraw()、canThrow()；toArray() / fromArray()（不合法 → idle）
  InvalidRitualAction.php  DomainException
  Ritual.php               服務：__construct(StickDraw, MoonBlocks)；start、draw、throw、leave
                           先檢查階段，不允許時丟例外且不呼叫亂數
app/Support/RitualSession.php   讀寫 Laravel session 的 `ritual` 鍵
```

常數 `RitualState::MAX_DRAWS = 3`。

### PBT

`tests/Unit/Ritual/RitualStateMachineTest.php`：產生任意長度（1–40）的操作序列（start、draw、throw、leave），亂數用 seeded 引擎；對每一步檢查：

- 不允許的操作丟 `InvalidRitualAction` 且狀態不變；
- `draws ≤ 3`；
- 只有 `confirmed` 有可開的籤，且 `lastThrow` 是聖筊；
- 籤號只在 draw 時改變；立筊後 draws 不變；
- 一個 oracle 模型（簡單的規則重寫）與實作的階段一致。

## 步驟

- [ ] 1. RitualPhase、RitualState、InvalidRitualAction、Ritual
  - _Requirements: RITE-REQ-001, RITE-REQ-002, RITE-REQ-004, RITE-REQ-005, RITE-REQ-006, RITE-REQ-007, RITE-REQ-010, RITE-REQ-011_
- [ ] 2. RitualSession（Laravel session）與序列化
  - _Requirements: RITE-REQ-012, RITE-REQ-013_
- [ ] 3. 單元測試與 property-based test
  - _Requirements: RITE-REQ-001, RITE-REQ-002, RITE-REQ-003, RITE-REQ-004, RITE-REQ-005, RITE-REQ-006, RITE-REQ-007, RITE-REQ-008, RITE-REQ-009, RITE-REQ-010, RITE-REQ-011, RITE-REQ-012, RITE-REQ-013_
- [ ] 4. 全部檢查
  - _Requirements: 全部_
