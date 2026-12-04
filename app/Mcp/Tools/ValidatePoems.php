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
 * Format check with the site's own validator (MCP-REQ-009).
 * Format errors are data, not a tool error.
 */
#[Description('Check a poem file with the same validator the website uses. Returns valid, the number of pending, draft and published poems, how many are not reviewed, and every format error.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ValidatePoems extends Tool
{
    protected string $name = 'validate-poems';

    public function handle(Request $request, PoemCatalog $catalog, PoemValidator $validator): Response|ResponseFactory
    {
        $request->validate(['set' => PoemPayload::SET_RULES], ['set' => PoemPayload::SET_MESSAGE]);

        $set = PoemPayload::set($request);
        $data = PoemPayload::read($catalog, $set);

        if ($data instanceof Response) {
            return $data;
        }

        $errors = $validator->errors($data);
        $poems = is_array($data['poems'] ?? null) ? array_filter($data['poems'], 'is_array') : [];
        $statuses = array_count_values(array_filter(array_column($poems, 'status'), 'is_string'));

        return Response::structured([
            'set' => $set,
            'valid' => $errors === [],
            'pending' => $statuses['pending'] ?? 0,
            'draft' => $statuses['draft'] ?? 0,
            'published' => $statuses['published'] ?? 0,
            'unreviewed' => count(array_filter($poems, fn (array $poem) => ($poem['reviewed'] ?? null) !== true)),
            'errors' => $errors,
        ]);
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'set' => $schema->string()->description('Poem set name. Defaults to liushi-jiazi.'),
        ];
    }
}
