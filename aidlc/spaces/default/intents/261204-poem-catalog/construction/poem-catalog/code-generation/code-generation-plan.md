# Code Generation Plan：poem-catalog

## 做法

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

## 步驟

- [ ] 1. Grade、Verdict、Poem、PoemCatalog、PoemValidator
  - _Requirements: POEM-REQ-001, POEM-REQ-002, POEM-REQ-003, POEM-REQ-004, POEM-REQ-005, POEM-REQ-006, POEM-REQ-007, POEM-REQ-008_
- [ ] 2. 籤詩檔（第一首已發布、59 首待完成）
  - _Requirements: POEM-REQ-011_
- [ ] 3. poems:validate 指令
  - _Requirements: POEM-REQ-009_
- [ ] 4. H6 poem-validate hook
  - _Requirements: POEM-REQ-010_
- [ ] 5. 測試與全部檢查
  - _Requirements: 全部_
