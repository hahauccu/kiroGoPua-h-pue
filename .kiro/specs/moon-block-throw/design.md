# Design Document：moon-block-throw

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-moon-block-throw/construction/moon-block-throw/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/moon-block-throw/requirements.md`

## Overview

```
app/Domain/Ritual/
  BlockFace.php      enum string: flat, round, standing；fromRoll(int 0..399)
  ThrowOutcome.php   enum string: sheng, xiao, yin, li；classify(BlockFace, BlockFace)、isSuccess()、consumesAttempt()
  BlockThrow.php     final readonly：left、right、outcome；toArray()
  MoonBlocks.php     final：__construct(RandomSource)；throw(): BlockThrow
```

- 權重常數：`BlockFace::ROLL_MAX = 399`、`FLAT_MAX = 198`、`ROUND_MAX = 397`。
- `classify` 用 `match`：任一 standing → li；兩面不同 → sheng；兩 flat → xiao；兩 round → yin。

### 需求與測試對照

| 需求 | 測試（`tests/Unit/Ritual/`） |
|---|---|
| THROW-REQ-001 | BlockFaceTest：0–399 每個值的對應（窮舉）；邊界 198/199、397/398 |
| THROW-REQ-002 | MoonBlocksTest：以記錄呼叫的假 RandomSource 確認恰好兩次 `int(0, 399)` |
| THROW-REQ-003–006 | ThrowOutcomeTest：9 種組合窮舉；PBT：任意兩面、左右互換結果相同 |
| THROW-REQ-007 | ThrowOutcomeTest |
| THROW-REQ-008 | MoonBlocksTest：PBT（seeded）回傳的結果等於 classify(left, right)；toArray 欄位 |
| THROW-REQ-009 | ProbabilityTest：窮舉 160,000 種組合 |
| THROW-REQ-010 | ProbabilityTest：正式引擎 100,000 次卡方 |
