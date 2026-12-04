<?php

namespace App\Mcp\Tools;

use App\Domain\Poems\PoemCatalog;
use App\Domain\Poems\PoemValidator;
use App\Mcp\Support\PoemPayload;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * Poem by number, with the same fields as GET /ritual/fortune (MCP-REQ-004, MCP-REQ-006).
 */
#[Description('Get one poem by its number (1-60): Chinese lines, grade, verdict, English translation and explanation, exactly as the website shows them, plus "published". Drafts and pending poems are returned too.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GetPoemByNumber extends Tool
{
    public const NUMBER_MESSAGE = 'number must be an integer from 1 to 60.';

    protected string $name = 'get-poem-by-number';

    public function handle(Request $request, PoemCatalog $catalog, PoemValidator $validator): Response|ResponseFactory
    {
        $valid = $request->validate([
            'number' => ['bail', 'required', 'integer:strict', 'between:1,60'],
            'set' => PoemPayload::SET_RULES,
        ], [
            'number' => self::NUMBER_MESSAGE,
            'set' => PoemPayload::SET_MESSAGE,
        ]);

        return PoemPayload::poem($catalog, $validator, $valid['number'], PoemPayload::set($request));
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'number' => $schema->integer()->min(1)->max(60)->description('Poem number, 1-60.')->required(),
            'set' => $schema->string()->description('Poem set name. Defaults to liushi-jiazi.'),
        ];
    }
}
