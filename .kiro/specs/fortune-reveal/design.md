# Design Document：fortune-reveal

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-fortune-reveal/construction/fortune-reveal/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/fortune-reveal/requirements.md`

## Overview

```
app/Domain/Poems/PoemNotAvailable.php      DomainException（籤詩未發布）
app/Http/Resources/PoemResource.php        REVL-REQ-002 的 JSON 形狀
app/Http/Controllers/RitualController.php  fortune()：revealableStick() 為 null → InvalidRitualAction（409）；
                                           未發布 → PoemNotAvailable（404）；回應 no-store
bootstrap/app.php                          PoemNotAvailable → 404 JSON
routes/web.php                             GET /ritual/fortune（ritual.fortune）
```

PBT（REVL-REQ-005）：任意 HTTP 操作序列，每一步之後請求 `/ritual/fortune`，200 ⇔ `phase = confirmed`，且 `number` 等於狀態中的籤號；409 時回應不含 `lines`、`explanation`。
