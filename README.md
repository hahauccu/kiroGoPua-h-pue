<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## 開發用 MCP server

`oracle-poems` 是只在開發時使用的本機 MCP server（`laravel/mcp`，只在 `require-dev`）。它讓 Kiro 依籤號或干支查籤詩，並用網站同一個 `PoemValidator` 檢查 `resources/poems/` 的籤詩檔與審稿進度。四個 tool 都只讀，不寫檔、不連資料庫或網路，也不呼叫任何 LLM；網站上沒有 MCP 端點。

| Tool | 用途 |
|---|---|
| `get-poem-by-number` | 依籤號（1–60 的整數）取一首籤詩，欄位與 `GET /ritual/fortune` 相同，另加 `published` |
| `get-poem-by-ganzhi` | 依干支（例如「甲子」為第 1 首、「乙丑」為第 7 首）取籤詩 |
| `validate-poems` | 檢查籤詩檔，回傳 `valid`、各狀態數量、未審稿數量與所有格式錯誤 |
| `list-unreviewed-poems` | 依籤號列出 `reviewed` 不是 `true` 的籤詩 |

每個 tool 都接受選填的 `set`（預設 `liushi-jiazi`）。

手動啟動：`php artisan mcp:start oracle-poems`（以 stdio 溝通）。要讓 Kiro 使用，把下面這段加進 `.kiro/settings/mcp.json` 的 `mcpServers`：

```json
"oracle-poems": {
  "command": "php",
  "args": ["artisan", "mcp:start", "oracle-poems"],
  "disabled": false,
  "autoApprove": ["get-poem-by-number", "get-poem-by-ganzhi", "validate-poems", "list-unreviewed-poems"]
}
```
