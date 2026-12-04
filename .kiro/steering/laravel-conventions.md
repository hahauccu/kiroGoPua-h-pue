---
inclusion: fileMatch
fileMatchPattern: ["app/**", "routes/**", "database/**", "tests/**", "config/**"]
---

# Laravel 慣例（Laravel 12）

## 查文件

- 不確定 Laravel 12 的 API 時，先用 Laravel Boost MCP 的 `search-docs` 查，再寫程式。
- Boost 的其他工具（`database-query`、`database-schema`、`last-error`、`read-log-entries`）只用來讀取，不用來改資料。

## 程式

- 設定值透過 `config()` 讀取；`env()` 只出現在 `config/*.php`。
- 驗證放在 Form Request；控制器保持薄，規則放在 `app/` 底下的獨立類別（之後的 rng-engine、moon-block-throw 等）。
- 資料庫只用 Eloquent 或 Query Builder 的可攜寫法，SQLite（本機、測試）與 MySQL（正式）都要能跑。
- 路由都要命名（`->name()`）。

## 測試

- 用 Pest。測試名稱以需求 ID 開頭：`it('THROW-REQ-003: ...', ...)`，讓 spec-test-skeleton hook 能追蹤覆蓋情況。
- 規則類別放 `tests/Unit`；HTTP 與整合放 `tests/Feature`。
- 用到亂數的測試，一律注入固定 seed 的引擎，讓失敗可以重現。

## 檢查

存檔時 php-quality hook 會自動跑 Pint 與相關測試；提交前跑 `composer lint`、`composer analyse`、`composer test`。

## 永遠不要

### 1. 永遠不要憑記憶寫 Laravel API

```text
錯誤：直接寫出不確定存不存在的方法或設定鍵
正確：先用 Boost search-docs 查 Laravel 12 文件，再照文件寫
```

擋下它的：沒有自動檢查；靠本 steering 與 Larastan（`composer analyse`）找出不存在的方法。

### 2. 永遠不要寫資料庫專屬的 SQL

```php
// 錯誤：MySQL 專用
DB::statement('ALTER TABLE readings MODIFY name VARCHAR(40)');
$table->enum('outcome', ['sheng', 'xiao']);
```

```php
// 正確：兩種資料庫都支援
$table->string('outcome', 16);
```

擋下它的：migration-reminder hook（新增 migration 時提醒）；deployment spec 在 MySQL 上跑一次測試（待實作）。

### 3. 永遠不要在 RNG 類別以外呼叫亂數函式

```php
// 錯誤
$stick = random_int(1, 60);
```

```php
// 正確
$stick = $this->rng->int(1, 60);
```

擋下它的：`tests/Unit/Random/RandomArchTest.php`（RNG-REQ-007，Pest arch test）。正式程式碼只能透過 `App\Domain\Random\RandomSource` 取得亂數；測試注入 `Tests\Support\SeededRandomSource`。

### 4. 永遠不要在 runtime 呼叫付費 LLM

```php
// 錯誤
Http::post('https://api.openai.com/v1/chat/completions', [...]);
```

```text
正確：AI 只在開發時產生靜態內容（poem-content spec），runtime 只讀檔案
```

擋下它的：`tests/Unit/Poems/NoRuntimeLlmTest.php`（CONT-REQ-012：`app/` 不得使用 HTTP client，也不得出現 LLM 服務的網址）。翻譯由 poem-translate hook（H7）在開發時驅動 agent 產生，結果存成 `resources/poems/` 的靜態檔。

### 5. 永遠不要寫 `.env` 或在 `config/*.php` 以外用 `env()`

```php
// 錯誤
$key = env('APP_KEY');           // 在 app/ 裡
file_put_contents(base_path('.env'), ...);
```

```php
// 正確
$key = config('app.key');
```

擋下它的：repo-guard hook 擋下 agent 寫入 `.env*`；`env()` 的使用目前沒有自動檢查。
