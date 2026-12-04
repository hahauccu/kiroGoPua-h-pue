---
inclusion: fileMatch
fileMatchPattern: ["resources/poems/**"]
---

# 籤詩格式

> 資料檔：`resources/poems/<set>.json`（目前 `liushi-jiazi.json`）。格式由 `App\Domain\Poems\PoemValidator` 定義與檢查。

## 檔案格式

每首一個物件：`number`、`ganzhi`、`status`（`published` / `draft` / `pending`）、`grade`、`lines`（4 句）、`variants`、`translation.en`（4 句）、`explanation.zh`、`explanation.en`、`source`、`reviewed`。`pending` 的籤除了 `number`、`ganzhi`、`status`、`reviewed` 以外都必須是 `null`；`draft` 必須有原詩，其餘可以暫缺，且不得標為已審稿。

等級與判斷：上上、大吉、上吉、上、中吉 → 吉（Favorable）；中平、中 → 平（Neutral）；下、下下 → 凶（Unfavorable）。

## 來源與等級（D-27）

- 原詩：六十甲子籤（天上聖母靈籤）通行版。主表 gods-birth.com 的 60 首對照頁（逐字照錄台灣好廟網 temples.tw/stick/fs60，註明為傳統公有文本）；以 pdways 知籤意 60 首逐字校對無差異；台灣好廟網第 1、2、21、46、60 籤抽查一致。原始匯入檔：`resources/poems/imports/liushi-jiazi.lines.json`。
- 等級：採用 60 首齊全的 `level_spiritfile`（大吉 15、上吉 11、中吉 11、中平 11、下 10、下下 2）。`level_jianan` 只有 12 首、且含「中下」，不採用。
- 更新原詩或等級：`php artisan poems:import-lines <file> --grade-field=level_spiritfile`，再 `php artisan poems:publish`。

存檔後 poem-validate hook 會自動執行 `php artisan poems:validate`；上線前用 `--complete` 確認 60 首都已發布並審稿。

## 內容

- 六十甲子籤，共 60 首，籤號 1–60。
- 每首四句、每句七字，原文為繁體中文。
- 吉凶保留傳統等級（例如上上、上吉、中吉、中平、下下），並附英文對照（例如上上 = Great Fortune）。
- 英譯與中英解籤在開發時用 AI 產生，人工審稿後才進資料（D-13）。

## 干支順序

每個天干管六首。陽干（甲、丙、戊、庚、壬）依序配子、寅、辰、午、申、戌；陰干（乙、丁、己、辛、癸）依序配丑、卯、巳、未、酉、亥。

| 籤號 | 1 | 6 | 7 | 11 | 14 | 60 |
|---|---|---|---|---|---|---|
| 干支 | 甲子 | 甲戌 | 乙丑 | 乙酉 | 丙寅 | 癸亥 |

（第 6、11、14 首已與公開資料核對，見 `aidlc/spaces/default/knowledge/`。）

## 永遠不要

### 1. 永遠不要轉載現代白話解籤或他人的英譯

```text
錯誤：從網站複製某廟的白話解說或英文翻譯
正確：只用公有領域的古詩原文；解籤與英譯自行產生並審稿
```

擋下它的：poem-content spec 的人工審稿流程（待實作）。

### 2. 永遠不要改動原詩用字

```text
錯誤：把「日出便見風雲散」改成「日出就見風雲散」讓它比較好懂
正確：原詩照錄；白話意思寫在解籤欄位
```

擋下它的：`App\Domain\Poems\PoemValidator`（四句、每句七個漢字、無標點）、`php artisan poems:validate`，以及 agent 存檔籤詩檔時自動執行的 poem-validate hook（H6）。原詩用字本身是否與來源一致，靠 poem-content 的人工審稿（`reviewed`）。

### 3. 永遠不要自行編排干支

```php
// 錯誤：當成一般的六十甲子循環
$ganzhi = $stems[($n - 1) % 10].$branches[($n - 1) % 12]; // 第 2 首會變成乙丑
```

```php
// 正確：每個天干管六首
$stem = intdiv($n - 1, 6);
$branch = ($stem % 2 === 0 ? '子寅辰午申戌' : '丑卯巳未酉亥')[($n - 1) % 6];
```

擋下它的：`tests/Unit/Ritual/StickTest.php`（DRAW-REQ-004、005、008：60 首窮舉、檢查點、陰陽同屬的 PBT）。實作在 `App\Domain\Ritual\Stick::ganzhi()`。
