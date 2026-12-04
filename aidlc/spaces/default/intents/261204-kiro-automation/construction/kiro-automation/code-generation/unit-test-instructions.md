# Unit Test Instructions：kiro-automation

```sh
./vendor/bin/pest tests/Feature/KiroHooks      # hooks 與 steering
./vendor/bin/pest --exclude-group=slow         # 略過會真的跑 Pint / Pest 的兩個 H1 測試
```

## 手動執行 hook 腳本

```sh
echo '{"tool_name":"fs_write","tool_input":{"path":".env","text":"x"}}' | php .kiro/hooks/bin/repo-guard.php; echo "exit $?"   # 2
php .kiro/hooks/bin/php-quality.php app/Models/User.php                                                                       # Pint + 相關測試
php .kiro/hooks/bin/spec-test-skeleton.php .kiro/specs/kiro-automation/requirements.md
php .kiro/hooks/bin/usage-report.php
```

手動執行會寫入真實的 `.kiro/logs/usage.jsonl`；只想測試時設定 `KIRO_USAGE_LOG=/tmp/usage.jsonl`。

## 測試檔對照

| 檔案 | 需求 |
|---|---|
| `LibTest.php` | KIRO-REQ-021、024、026 |
| `RepoGuardTest.php` | KIRO-REQ-007、013、014、015 |
| `PhpQualityTest.php` | KIRO-REQ-007、009、010、011、012 |
| `SpecTestSkeletonTest.php` | KIRO-REQ-007、016、017、018、019 |
| `MigrationReminderTest.php` | KIRO-REQ-020 |
| `UsageLogTest.php` | KIRO-REQ-007、021、022、024、025 |
| `HookDefinitionsTest.php` | KIRO-REQ-006、007、008 |
| `SteeringTest.php` | KIRO-REQ-001–005、027 |

KIRO-REQ-023（H1–H3 記錄結果與耗時）由 RepoGuardTest、PhpQualityTest、SpecTestSkeletonTest 中對 `log` 的斷言覆蓋。
