# Design Document：ritual-ui-flow

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-ritual-ui-flow/construction/ritual-ui-flow/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/ritual-ui-flow/requirements.md`

## Overview

```
resources/js/ritual.js            Alpine.data('ritual')：畫面狀態、呼叫 /ritual/*、播放 draw／toss／cabinet 動畫
resources/js/stage.js             registerRitual(Alpine, { draw, toss, cabinet })
resources/views/home.blade.php    各畫面（首頁、默想、搖籤、擲筊、結果、用完次數、籤詩與分享）
```

- 畫面只送動作名稱與分享姓名；籤號、擲筊結果、抽籤次數一律用伺服器回傳的狀態。
- 沒有 WebGL 時 `currentDraw()` 等回傳 null，流程略過動畫。
- D-28（使用者：「先不管測試了快點做完上線 最後１小時」）：本 spec 不新增自動測試，以 puppeteer 實際點完整個流程確認；既有測試必須仍通過。
