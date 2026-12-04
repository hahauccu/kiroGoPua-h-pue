# Code Generation Plan：stick-draw

## 做法

```
app/Domain/Ritual/
  Stick.php        final readonly：number；ganzhi()、numeral()、label()；__construct 驗證 1..60
  StickDraw.php    final：__construct(RandomSource)；draw(): Stick
```

- 常數 `Stick::COUNT = 60`、`STEMS = '甲乙丙丁戊己庚辛壬癸'`、`YANG_BRANCHES = '子寅辰午申戌'`、`YIN_BRANCHES = '丑卯巳未酉亥'`。
- 中文數字：1–10 直接查表；11–19 為「十」+ 個位；20 以上為 十位 +「十」+ 個位。

| 需求 | 測試（`tests/Unit/Ritual/`） |
|---|---|
| DRAW-REQ-001 | StickDrawTest：記錄呼叫恰好一次 `int(1, 60)` |
| DRAW-REQ-002 | StickDrawTest：PBT |
| DRAW-REQ-003 | StickDrawTest：卡方 df 59 |
| DRAW-REQ-004–006、008 | StickTest：60 首窮舉、檢查點、範圍外 PBT、陰陽同屬 |
| DRAW-REQ-007 | StickTest：資料集 |

## 步驟

- [ ] 1. Stick 與 StickDraw
  - _Requirements: DRAW-REQ-001, DRAW-REQ-004, DRAW-REQ-006, DRAW-REQ-007_
- [ ] 2. 測試（窮舉、PBT、分布）
  - _Requirements: DRAW-REQ-001, DRAW-REQ-002, DRAW-REQ-003, DRAW-REQ-004, DRAW-REQ-005, DRAW-REQ-006, DRAW-REQ-007, DRAW-REQ-008_
- [ ] 3. 全部檢查
  - _Requirements: 全部_
