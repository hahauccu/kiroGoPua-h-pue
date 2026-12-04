<?php

namespace App\Mcp\Tools;

use App\Domain\Poems\PoemCatalog;
use App\Domain\Poems\PoemValidator;
use App\Domain\Ritual\Stick;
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
 * Poem by stem-branch, e.g. 甲子 → No. 1 (MCP-REQ-005, MCP-REQ-007).
 */
#[Description('Get one poem by its stem-branch (ganzhi), e.g. 甲子 for No. 1 or 乙丑 for No. 7. Returns the same result as get-poem-by-number for that number.')]
#[IsReadOnly]
#[IsIdempotent]
#[IsOpenWorld(false)]
class GetPoemByGanzhi extends Tool
{
    public const GANZHI_MESSAGE = 'ganzhi must be one of the 60 stem-branch pairs of this set, e.g. 甲子 (No. 1) or 乙丑 (No. 7).';

    protected string $name = 'get-poem-by-ganzhi';

    public function handle(Request $request, PoemCatalog $catalog, PoemValidator $validator): Response|ResponseFactory
    {
        $request->validate([
            'ganzhi' => ['bail', 'required', 'string'],
            'set' => PoemPayload::SET_RULES,
        ], [
            'ganzhi' => self::GANZHI_MESSAGE,
            'set' => PoemPayload::SET_MESSAGE,
        ]);

        $number = self::numbers()[trim((string) $request->get('ganzhi'))] ?? null;

        if ($number === null) {
            return Response::error(self::GANZHI_MESSAGE);
        }

        return PoemPayload::poem($catalog, $validator, $number, PoemPayload::set($request));
    }

    /**
     * Stem-branch → poem number, built from Stick so both always agree.
     *
     * @return array<string, int>
     */
    public static function numbers(): array
    {
        $numbers = [];

        for ($n = 1; $n <= Stick::COUNT; $n++) {
            $numbers[(new Stick($n))->ganzhi()] = $n;
        }

        return $numbers;
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        return [
            'ganzhi' => $schema->string()->description('Stem-branch in Chinese, e.g. 甲子.')->required(),
            'set' => $schema->string()->description('Poem set name. Defaults to liushi-jiazi.'),
        ];
    }
}
