# Build Instructions：Oracle Sticks（截至 project-bootstrap）

## 需求

- PHP 8.3（`composer.json` 要求 `^8.2`；Pest 4 開發相依需要 8.3）
- Composer 2.x、Node 20.19 以上（CI 用 22）、SQLite

## 本機

```sh
composer install --no-interaction </dev/null
npm ci
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm run build        # 或 npm run dev
php artisan serve
```

## 檢查

```sh
composer lint && composer analyse && composer test && npm run build
```

## CI

`.github/workflows/ci.yml`：每次 push 與 pull request 執行上面四項檢查。唯讀權限，不使用任何 repository secret，不部署。

## 正式環境

由使用者在自己的機器上處理（D-22），不在 repo 內。與平台無關的準備事項在 intent 18 deployment。
