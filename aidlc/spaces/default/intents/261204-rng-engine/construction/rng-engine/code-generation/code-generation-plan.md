# Code Generation Plan：rng-engine

> 鏡像：「做法」→ `.kiro/specs/rng-engine/design.md`；「步驟」→ `.kiro/specs/rng-engine/tasks.md`

## 做法

### 類別

```
app/Domain/Random/
  RandomSource.php          interface: int(int $min, int $max): int
  SecureRandomSource.php    final; new Randomizer(new Secure())；min > max 丟 InvalidArgumentException
app/Providers/AppServiceProvider.php   singleton(RandomSource::class, SecureRandomSource::class)
tests/Support/
  SeededRandomSource.php    Randomizer(new Xoshiro256StarStar(seed))；同樣的參數檢查
  Property.php              forAll(callable $generate, callable $property, int $runs = 200)
```

### forAll

- seed：`PBT_SEED` 環境變數，否則 `random_int(0, PHP_INT_MAX)`（測試程式碼可以用 `random_int`；arch test 只限制 `app/`）。
- 每次 `$generate(SeededRandomSource $rng)` 產生一組輸入，再呼叫 `$property(...$input)`；property 丟出任何例外或回傳 `false` 都算失敗。
- 失敗時丟出 `PropertyFailed`，訊息含 seed、第幾次、輸入的 `var_export`，以及「`PBT_SEED=<seed> ./vendor/bin/pest --filter=...` 可重現」。
- 不做縮小（shrinking）：輸入本身已經很小，回報 seed 足以重現。

### 卡方臨界值

自由度 9、顯著水準 1e-6 的臨界值約為 45.0；測試中以 PHP 計算正規化不完全 gamma 函數驗證這個值（避免憑記憶寫常數），門檻取計算值。

### 需求與測試對照

| 需求 | 測試 |
|---|---|
| RNG-REQ-001、003 | `tests/Unit/Random/RandomSourceTest.php`（PBT，兩個引擎） |
| RNG-REQ-002 | `tests/Feature/Random/RandomBindingTest.php` |
| RNG-REQ-004 | RandomSourceTest（PBT：任意 min > max） |
| RNG-REQ-005 | `tests/Unit/Random/SeededRandomSourceTest.php`（PBT） |
| RNG-REQ-006、007 | `tests/Unit/Random/RandomArchTest.php`（Pest arch） |
| RNG-REQ-008 | `tests/Unit/Random/UniformityTest.php` |
| RNG-REQ-009 | `tests/Unit/Random/PropertyHarnessTest.php` |

## 步驟

- [ ] 1. RandomSource 介面與 SecureRandomSource，容器綁定
  - _Requirements: RNG-REQ-001, RNG-REQ-002, RNG-REQ-004_
- [ ] 2. 測試支援：SeededRandomSource、forAll、composer autoload-dev
  - _Requirements: RNG-REQ-005, RNG-REQ-009_
- [ ] 3. property-based test 與綁定測試
  - _Requirements: RNG-REQ-001, RNG-REQ-002, RNG-REQ-003, RNG-REQ-004, RNG-REQ-005, RNG-REQ-009_
- [ ] 4. arch test 與均勻性檢查
  - _Requirements: RNG-REQ-006, RNG-REQ-007, RNG-REQ-008_
- [ ] 5. 全部檢查（lint、analyse、test、build）
  - _Requirements: 全部_
