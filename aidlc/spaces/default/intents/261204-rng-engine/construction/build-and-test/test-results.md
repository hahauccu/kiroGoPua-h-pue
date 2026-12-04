# Test Results：rng-engine

| 需求 | 測試 | 結果 |
|---|---|---|
| RNG-REQ-001、003 | RandomSourceTest：500 組任意邊界 × 2 個引擎（PBT）；min = max；小範圍兩端都抽得到 | 通過 |
| RNG-REQ-002 | RandomBindingTest：單例、引擎為 `Random\Engine\Secure`；local、testing、production 三種環境 | 通過 |
| RNG-REQ-004 | RandomSourceTest：任意 min > max 都丟 `InvalidArgumentException`（PBT） | 通過 |
| RNG-REQ-005 | SeededRandomSourceTest：100 個 seed 序列可重現（PBT）；200 個 seed 互不相同 | 通過 |
| RNG-REQ-006、007 | RandomArchTest（Pest arch）；反向檢查：放入在 `app/` 呼叫 `random_int` 的探測類別時測試失敗，移除後通過 | 通過 |
| RNG-REQ-008 | UniformityTest：100,000 次 `int(0, 9)` 卡方 < 44.81（df 9、α 1e-6，臨界值由程式計算並與教科書值 16.919、27.877、3.841 核對）；偏差 6% 的資料會被拒絕 | 通過 |
| RNG-REQ-009 | PropertyHarnessTest：失敗訊息含 seed、第幾次、輸入、重現指令；`PBT_SEED` 重現相同輸入 | 通過 |

整套：115 passed（2,435 assertions）；lint、analyse、build 通過。

備註：使用者在 `tests/Unit/ExampleTest.php` 加入的 `//test`（hook 探測）不符合 Pint 格式，未納入 commit。
