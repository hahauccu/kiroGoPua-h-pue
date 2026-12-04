# Unit Test Instructions：project-bootstrap

## 第一次在新機器上執行

```sh
composer install --no-interaction </dev/null
npm ci
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
```

## 品質檢查（與 CI 相同順序）

```sh
composer lint      # Pint 格式檢查
composer analyse   # Larastan level 6
composer test      # Pest（SQLite in-memory）
npm run build      # Vite
```

只跑某一條需求的測試：`./vendor/bin/pest --filter='BOOT-REQ-016'`

## 測試檔對照

| 檔案 | 需求 |
|---|---|
| `tests/Feature/Bootstrap/SkeletonTest.php` | BOOT-REQ-001、003、006、011、012 |
| `tests/Feature/Bootstrap/DependenciesTest.php` | BOOT-REQ-004、007、008、009、010、013 |
| `tests/Feature/Bootstrap/BoostMcpTest.php` | BOOT-REQ-014、015 |
| `tests/Feature/Bootstrap/RepositoryRulesTest.php` | BOOT-REQ-016、017 |
| `tests/Feature/Bootstrap/HomePageTest.php` | BOOT-REQ-018、019 |
| `tests/Feature/Bootstrap/CiWorkflowTest.php` | BOOT-REQ-020、021（內容檢查；實際執行需 push 到 GitHub） |

## 注意

- 在 agent 的 shell 執行 Composer 時，加 `--no-interaction` 並把標準輸入導向 `/dev/null`，否則會卡住。
- BOOT-REQ-002（`.kiro/`、`aidlc/` 未被修改）是一次性的建立流程檢查，記錄在 build-and-test 的 `test-results.md`，沒有對應的自動測試。
