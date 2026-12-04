<?php

use App\Mcp\Servers\PoemServer;
use Laravel\Mcp\Facades\Mcp;

/*
|--------------------------------------------------------------------------
| MCP servers (poem-mcp-server spec)
|--------------------------------------------------------------------------
|
| Development only: laravel/mcp is a dev dependency, so production installs
| (composer install --no-dev) never load this file. The server runs over
| stdio for Kiro; the website exposes no MCP endpoint (MCP-REQ-002).
|
*/

Mcp::local('oracle-poems', PoemServer::class);
