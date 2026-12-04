<?php

namespace App\Mcp\Tools;

use App\Domain\Poems\PoemCatalog;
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
 * Review progress: every poem whose "reviewed" is not true (MCP-REQ-010).
 */
#[Description('List the poems that a human has not reviewed yet ("reviewed" is not true), in number order, with number, ganzhi and status.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class ListUnreviewedPoems extends Tool
{
    protected string $name = 'list-unreviewed-poems';

    public function handle(Request $request, PoemCatalog $catalog): Response|ResponseFactory
    {
        $request->validate(['set' => PoemPayload::SET_RULES], ['set' => PoemPayload::SET_MESSAGE]);

        $set = PoemPayload::set($request);
        $data = PoemPayload::read($catalog, $set);

        if ($data instanceof Response) {
            return $data;
        }

        $unreviewed = [];

        foreach (is_array($data['poems'] ?? null) ? $data['poems'] : [] as $poem) {
            if (is_array($poem) && ($poem['reviewed'] ?? null) !== true) {
                $unreviewed[] = [
                    'number' => $poem['number'] ?? null,
                    'ganzhi' => $poem['ganzhi'] ?? null,
                    'status' => $poem['status'] ?? null,
                ];
            }
        }

        usort($unreviewed, fn (array $a, array $b) => $a['number'] <=> $b['number']);

        return Response::structured([
            'set' => $set,
            'count' => count($unreviewed),
            'poems' => $unreviewed,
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
