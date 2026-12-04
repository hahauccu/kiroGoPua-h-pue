---
inclusion: always
---

# 儀式規則

> 來源：`aidlc/.../261204-oracle-sticks-scope/ideation/approval-handoff/decision-log.md`（D-03–D-10）。數字改動必須先改 decision log 並經使用者核准。

## 流程

開始 → 默想（60 秒或「想好了」，前端提示）→ 抽籤 → 擲筊 → 聖筊：到籤詩櫃取籤詩 → 解籤 → 選填姓名產生專屬連結。

## 數字

| 規則 | 值 |
|---|---|
| 單片筊落地權重（平面朝上 : 凸面朝上 : 立起） | 199 : 199 : 2，每片獨立以 `0..399` 抽一次 |
| 兩片組合 | 聖筊（一平一凸）49.50%、笑筊（兩平）24.75%、陰筊（兩凸）24.75%、立筊（至少一片立起）約 1.00% |
| 成功條件 | 擲一次，聖筊即成功 |
| 每輪抽籤上限 | 3 次（含第一次） |
| 立筊 | 不算成功也不算失敗；再擲一次，不消耗抽籤次數 |
| 用完 3 次 | 顯示「今日緣分未到，建議明天再來」，只有「重試」回首頁；不強制冷卻 |
| 籤號 | 1–60 均勻抽取 |

## 文案（主詞一律是 "The gods"）

| 結果 | EN 標題 | 中文標題 |
|---|---|---|
| 聖筊 | The gods say OK. | 聖筊：神明應允 |
| 笑筊 | The gods laugh. | 笑筊：神明笑而不答 |
| 陰筊 | The gods say no. | 陰筊：神明不允 |
| 立筊 | The gods are here. | 立筊：神明顯靈 |

完整說明文字見 `intent-capture-questions.md` Q25。

## 永遠不要

### 1. 永遠不要在前端產生或決定結果

```js
// 錯誤：前端擲筊
const outcome = Math.random() < 0.495 ? 'sheng' : 'xiao';
```

```js
// 正確：前端只送動作，播放伺服器給的結果
const { outcome } = await post('/ritual/throw');
playToss(outcome);
```

擋下它的：`tests/Feature/Scene/SceneFoundationTest.php` 的 SCENE-REQ-009（`resources/js/` 不得呼叫 `Math.random()` 或 `crypto.getRandomValues()`；故意在 `views.js` 加一個 `Math.random()` 時測試失敗）。伺服器端由 `RitualController` 只接受動作名稱（`POST /ritual/draw`、`/ritual/throw`），結果一律由伺服器產生。ritual-ui-flow spec（17）再加上「畫面只播放伺服器回傳的結果」的檢查。

### 2. 永遠不要採信前端送來的結果、籤號、seed 或機率

```php
// 錯誤
$stick = $request->integer('stick');
```

```php
// 正確：籤號只來自伺服器 session
$stick = $session->currentStick();
```

擋下它的：`tests/Feature/Ritual/RitualHttpTest.php` 的 HTTP-REQ-005 PBT（同一個 seed 跑兩次，一次附上隨機偽造的 body、query、header，回應必須完全相同）與 HTTP-REQ-006 arch test（`RitualController` 不得使用 `Request`）。故意讓控制器讀 `stick` 時，PBT 立刻失敗。分享連結由 `tests/Feature/Share/ShareLinkTest.php` 的 SHARE-REQ-004 PBT 把關（除了姓名，任何偽造欄位都不影響存下的紀錄）；故意讓它採用 `stick_number` 時，PBT 在第 2 組失敗。

### 3. 永遠不要改權重或用浮點數比較

```php
// 錯誤
$flatUp = mt_rand() / mt_getrandmax() < 0.4975;
```

```php
// 正確：整數權重，可注入的 CSPRNG
$roll = $rng->int(0, 399); // 0–198 平面朝上、199–397 凸面朝上、398–399 立起
```

擋下它的：`tests/Unit/Ritual/MoonBlocksTest.php`（0–399 窮舉、恰好兩次 `int(0, 399)`）與 `ThrowProbabilityTest.php`（400 × 400 窮舉的精確機率、十萬次卡方檢定）。實作在 `App\Domain\Ritual\BlockFace` / `MoonBlocks`。

### 4. 永遠不要讓立筊消耗抽籤次數

```php
// 錯誤
$session->attempts++; // 不論結果
```

```php
// 正確
if ($outcome !== Outcome::Standing) {
    $session->attempts++;
}
```

擋下它的：`tests/Unit/Ritual/RitualStateMachineTest.php`（任意 1–40 步操作序列 × 500 組的 property-based test，與獨立的規則模型比對階段與抽籤次數）。故意把立筊改成消耗次數時，這個測試在第 22 組失敗並回報可重現的 seed。實作在 `App\Domain\Ritual\RitualState::withThrow()`。

### 5. 永遠不要用 "God" 當主詞

```text
錯誤：God says OK.
正確：The gods say OK.
```

擋下它的：`tests/Unit/I18n/TranslationCatalogTest.php`。I18N-REQ-007 在 `lang/en/`、`resources/views/`、`resources/js/` 搜尋 `\bGod\b`（區分大小寫，"The gods" 不會中）；I18N-REQ-006 把四種結果的標題與說明逐字比對本檔「文案」表格與 Q25。文案在 `lang/en/ui.php`、`lang/zh_TW/ui.php`。
