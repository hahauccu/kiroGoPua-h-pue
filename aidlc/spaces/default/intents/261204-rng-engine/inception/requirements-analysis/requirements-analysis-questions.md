# Requirements Analysis：問題

> Intent：`261204-rng-engine`（RNG，精簡路線）
> 加速模式（D-26）：以下由 Kiro 依建議作答，標註「Kiro 代為決定」。使用者可隨時推翻。

## Q1. [Developer] 亂數介面

A. 一個介面 `RandomSource::int(min, max)`（閉區間），其他規則類別只依賴它（建議）
B. 直接在各處呼叫 `random_int()`
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q2. [Developer] 固定 seed 的引擎放哪裡？

A. 只放在 `tests/Support/`，正式程式碼裡完全沒有可預測的引擎（建議，從結構上保證正式環境不會用到）
B. 放在 `app/`，靠設定切換
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q3. [Developer] property-based test 的工具

Kiro 內建 PBT 只在 IDE 的 spec 流程中可用；本 spec 在對話中執行。

A. 在 `tests/Support/Property.php` 自寫 `forAll()`：固定 seed 產生輸入、失敗時回報 seed 與輸入、`PBT_SEED` 可重現（建議，D-21 的備案）
B. 引入第三方套件
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q4. [Developer] 均勻性檢查

A. 對正式引擎抽 100,000 次 `int(0, 9)`，卡方值低於顯著水準 1e-6 的臨界值才通過（建議，誤報機率極低）
B. 不檢查
X. Other (please specify)

[Answer]: A（Kiro 代為決定）

## Q5. [Developer] 防止繞過

A. Pest arch test：`app/` 中除了 `App\Domain\Random` 以外，不得呼叫 PHP 亂數函式、不得建立 `Random\Randomizer`；`app/` 完全不得使用可設定 seed 的引擎（建議）
B. 只靠 code review
X. Other (please specify)

[Answer]: A（Kiro 代為決定）
