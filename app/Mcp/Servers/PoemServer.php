<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\GetPoemByGanzhi;
use App\Mcp\Tools\GetPoemByNumber;
use App\Mcp\Tools\ListUnreviewedPoems;
use App\Mcp\Tools\ValidatePoems;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

/**
 * Local, read-only MCP server for the poem files (MCP-REQ-001, MCP-REQ-002).
 * Started by Kiro with `php artisan mcp:start oracle-poems`.
 */
#[Name('Oracle Sticks Poems')]
#[Version('1.0.0')]
#[Instructions(<<<'MARKDOWN'
    Read-only access to the Oracle Sticks poem files in resources/poems/.
    Look a poem up by number (1-60) with get-poem-by-number, or by its stem-branch
    (for example 甲子 is No. 1, 乙丑 is No. 7) with get-poem-by-ganzhi.
    Use validate-poems to check a poem file against the site's validator and
    list-unreviewed-poems to see which poems still need a human review.
    Every tool takes an optional "set" (default liushi-jiazi). Nothing is ever written.
    MARKDOWN)]
class PoemServer extends Server
{
    protected array $tools = [
        GetPoemByNumber::class,
        GetPoemByGanzhi::class,
        ValidatePoems::class,
        ListUnreviewedPoems::class,
    ];
}
