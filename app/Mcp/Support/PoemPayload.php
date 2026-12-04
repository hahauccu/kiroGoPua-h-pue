<?php

namespace App\Mcp\Support;

use App\Domain\Poems\Poem;
use App\Domain\Poems\PoemCatalog;
use App\Domain\Poems\PoemValidator;
use App\Http\Resources\PoemResource;
use Illuminate\Http\Request as HttpRequest;
use InvalidArgumentException;
use JsonException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use TypeError;

/**
 * Shared pieces of the poem tools (MCP-REQ-004, MCP-REQ-008).
 * Reads only through PoemCatalog::read() and PoemValidator; never writes.
 */
final class PoemPayload
{
    public const SET_MESSAGE = 'set must be a poem set name made of a-z, 0-9 and "-", e.g. liushi-jiazi.';

    /** Validation rules for the optional "set" argument. */
    public const SET_RULES = ['nullable', 'string'];

    /** The requested set, or the default set when none was given. */
    public static function set(Request $request): string
    {
        $set = $request->get('set');

        return is_string($set) ? $set : PoemCatalog::DEFAULT_SET;
    }

    /**
     * Decoded poem file. Bad set names, missing files and broken JSON become a tool error.
     *
     * @return array<string, mixed>|Response
     */
    public static function read(PoemCatalog $catalog, string $set): array|Response
    {
        try {
            return $catalog->read($set);
        } catch (InvalidArgumentException $e) {
            return Response::error($e->getMessage().' '.self::SET_MESSAGE);
        } catch (JsonException|TypeError $e) {
            return Response::error("Poem set {$set} is not a valid JSON object: {$e->getMessage()}");
        }
    }

    /**
     * One poem as the website shows it, plus whether it is published.
     * The file is read on every call so edits show up in a long-running server.
     */
    public static function poem(PoemCatalog $catalog, PoemValidator $validator, int $number, string $set): Response|ResponseFactory
    {
        $data = self::read($catalog, $set);

        if ($data instanceof Response) {
            return $data;
        }

        $errors = $validator->errors($data);

        if ($errors !== []) {
            return Response::error(
                "Poem set {$set} is invalid ({$set}.json has ".count($errors).' error(s)): '
                .implode('; ', array_slice($errors, 0, 5))
                .'. Run validate-poems for the full list.'
            );
        }

        foreach ($data['poems'] as $entry) {
            if ($entry['number'] === $number) {
                return self::structured(Poem::fromArray($entry));
            }
        }

        return Response::error("Poem {$number} does not exist in set {$set}.");
    }

    public static function structured(Poem $poem): ResponseFactory
    {
        return Response::structured([
            ...(new PoemResource($poem))->resolve(new HttpRequest),
            'published' => $poem->published,
        ]);
    }
}
