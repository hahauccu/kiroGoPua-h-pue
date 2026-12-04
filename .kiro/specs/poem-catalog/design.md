# Design Document：poem-catalog

> AI-DLC 正本：`aidlc/spaces/default/intents/261204-poem-catalog/construction/poem-catalog/code-generation/code-generation-plan.md`（本檔為鏡像，修改請先改正本）
> 需求：`.kiro/specs/poem-catalog/requirements.md`

## Overview

```
resources/poems/liushi-jiazi.json   {"set","name":{"zh","en"},"count":60,"poems":[...]}
app/Domain/Poems/
  Grade.php            enum：八個傳統等級；english()、verdict()
  Verdict.php          enum：favorable / neutral / unfavorable；zh()（吉 / 平 / 凶）
  Poem.php             final readonly：number、ganzhi、status、grade、lines、translation、explanation、source、reviewed
  PoemCatalog.php      load(set)、poem(set, number)；以 resources/poems/<set>.json 為來源
  PoemValidator.php    validate(array $data): list<string> 錯誤；pendingOrUnreviewed(array): list<int>
app/Console/Commands/ValidatePoems.php   poems:validate {set=liushi-jiazi} {--complete}
.kiro/hooks/poem-validate.json + bin/poem-validate.php   H6
```

每首的欄位：

```json
{ "number": 1, "ganzhi": "甲子", "status": "published", "grade": "上上",
  "lines": ["日出便見風雲散", "..."], "translation": {"en": ["...", "..."]},
  "explanation": {"zh": "...", "en": "..."}, "source": "...", "reviewed": false }
```

第一首的英譯與解籤沿用原型中使用者已看過的文字，`reviewed: false`，等 poem-content 審稿。
