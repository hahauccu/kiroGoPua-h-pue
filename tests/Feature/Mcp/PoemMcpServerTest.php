<?php

// Spec: .kiro/specs/poem-mcp-server/requirements.md

use App\Domain\Poems\PoemCatalog;
use App\Domain\Poems\PoemFile;
use App\Domain\Poems\PoemValidator;
use App\Domain\Ritual\Stick;
use App\Http\Resources\PoemResource;
use App\Mcp\Servers\PoemServer;
use App\Mcp\Tools\GetPoemByGanzhi;
use App\Mcp\Tools\GetPoemByNumber;
use App\Mcp\Tools\ListUnreviewedPoems;
use App\Mcp\Tools\ValidatePoems;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Server\Registrar;
use Laravel\Mcp\Server\Testing\TestResponse;
use Symfony\Component\Process\Process;
use Tests\Support\Property;
use Tests\Support\SeededRandomSource;

const MCP_TOOLS = ['get-poem-by-number', 'get-poem-by-ganzhi', 'validate-poems', 'list-unreviewed-poems'];

/** The raw JSON-RPC response behind a TestResponse. */
function mcpRaw(TestResponse $response): array
{
    return mcpJson((fn () => $this->response->toArray())->call($response));
}

/** A value as it looks after a JSON round trip. */
function mcpJson(mixed $value): mixed
{
    return json_decode(json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), true, flags: JSON_THROW_ON_ERROR);
}

/** @param array<string, mixed> $arguments */
function mcpCall(string $tool, array $arguments = []): array
{
    $class = [
        'get-poem-by-number' => GetPoemByNumber::class,
        'get-poem-by-ganzhi' => GetPoemByGanzhi::class,
        'validate-poems' => ValidatePoems::class,
        'list-unreviewed-poems' => ListUnreviewedPoems::class,
    ][$tool];

    return mcpRaw(PoemServer::tool($class, $arguments));
}

/** Structured content of a successful call; fails when the call was an error. */
function mcpOk(string $tool, array $arguments = []): array
{
    $raw = mcpCall($tool, $arguments);

    expect($raw['result']['isError'] ?? null)->toBeFalse(json_encode($raw, JSON_UNESCAPED_UNICODE));

    return $raw['result']['structuredContent'];
}

/**
 * True when the call ended in a tool error (not a JSON-RPC error, not an escaped
 * exception) whose text contains every $needle and which carries no poem.
 */
function mcpIsToolError(array $raw, string ...$needles): bool
{
    $result = $raw['result'] ?? null;

    if (! is_array($result) || ($result['isError'] ?? false) !== true || array_key_exists('structuredContent', $result)) {
        return false;
    }

    $text = implode(' ', array_column($result['content'] ?? [], 'text'));

    foreach ($needles as $needle) {
        if (! str_contains($text, $needle)) {
            return false;
        }
    }

    return ! str_contains($text, '日出便見');
}

/** The real poem file, decoded. */
function mcpRealData(): array
{
    return repoJson('resources/poems/liushi-jiazi.json');
}

/** Point the container's PoemCatalog at a temporary folder holding $data as <set>.json. */
function mcpUseFixture(array $data, string $set = PoemCatalog::DEFAULT_SET, ?string $dir = null): string
{
    $dir ??= tempDir();
    file_put_contents("{$dir}/{$set}.json", json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    app()->instance(PoemCatalog::class, new PoemCatalog(new PoemValidator, $dir));

    return $dir;
}

/** What the website shows for a poem, plus "published". */
function mcpExpected(PoemCatalog $catalog, int $number, string $set = PoemCatalog::DEFAULT_SET): array
{
    $poem = $catalog->poem($number, $set);

    return mcpJson([...(new PoemResource($poem))->resolve(new HttpRequest), 'published' => $poem->published]);
}

/** sha256 of every file under resources/poems/. */
function mcpPoemHashes(): array
{
    $hashes = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('poems'), FilesystemIterator::SKIP_DOTS)) as $file) {
        $hashes[$file->getPathname()] = hash_file('sha256', $file->getPathname());
    }

    ksort($hashes);

    return $hashes;
}

/** A pending and a draft poem that still pass the validator. */
function mcpWithUnpublished(array $data, int $pending, int $draft): array
{
    foreach (['grade', 'lines', 'variants', 'translation', 'explanation', 'source'] as $field) {
        $data['poems'][$pending - 1][$field] = null;
    }
    $data['poems'][$pending - 1]['status'] = 'pending';
    $data['poems'][$pending - 1]['reviewed'] = false;
    $data['poems'][$draft - 1]['status'] = 'draft';
    $data['poems'][$draft - 1]['reviewed'] = false;
    $data['poems'][$draft - 1]['translation'] = null;

    return $data;
}

/** @param list<mixed> $items */
function mcpPick(SeededRandomSource $rng, array $items): mixed
{
    return $items[$rng->int(0, count($items) - 1)];
}

// ---------------------------------------------------------------------------
// Requirement 1: local server
// ---------------------------------------------------------------------------

it('MCP-REQ-001: php artisan mcp:start oracle-poems answers initialize, tools/list and tools/call over stdio', function () {
    $lines = [
        ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => [
            'protocolVersion' => '2025-06-18', 'capabilities' => (object) [], 'clientInfo' => ['name' => 'pest', 'version' => '1'],
        ]],
        ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'],
        ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list', 'params' => (object) []],
        ['jsonrpc' => '2.0', 'id' => 3, 'method' => 'tools/call', 'params' => ['name' => 'get-poem-by-number', 'arguments' => ['number' => 1]]],
        ['jsonrpc' => '2.0', 'id' => 4, 'method' => 'tools/call', 'params' => ['name' => 'get-poem-by-ganzhi', 'arguments' => ['ganzhi' => '乙丑']]],
    ];
    $input = implode("\n", array_map(fn ($line) => json_encode($line, JSON_UNESCAPED_UNICODE), $lines))."\n";

    // stdin closes after the last line, so the server's read loop ends and the process exits.
    $process = new Process([PHP_BINARY, 'artisan', 'mcp:start', 'oracle-poems'], repoPath());
    $process->setInput($input);
    $process->setTimeout(60);
    $process->run();

    expect($process->getExitCode())->toBe(0, $process->getErrorOutput());

    $responses = [];
    foreach (array_filter(explode("\n", $process->getOutput())) as $line) {
        $message = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
        $responses[$message['id']] = $message;
    }

    expect(array_keys($responses))->toBe([1, 2, 3, 4])
        ->and($responses[1]['result']['serverInfo']['name'])->toBe('Oracle Sticks Poems')
        ->and($responses[1]['result']['capabilities'])->toHaveKey('tools');

    $tools = collect($responses[2]['result']['tools'])->keyBy('name');
    expect($tools->keys()->all())->toBe(MCP_TOOLS);
    foreach ($tools as $name => $tool) {
        expect($tool['annotations']['readOnlyHint'] ?? null)->toBeTrue("{$name} readOnlyHint")
            ->and($tool['annotations']['openWorldHint'] ?? null)->toBeFalse("{$name} openWorldHint")
            ->and($tool['description'])->not->toBe('');
    }

    expect($responses[3]['result']['isError'])->toBeFalse()
        ->and($responses[3]['result']['structuredContent']['ganzhi'])->toBe('甲子')
        ->and($responses[3]['result']['structuredContent']['lines'][0])->toBe('日出便見風雲散')
        ->and($responses[4]['result']['structuredContent']['number'])->toBe(7);
});

it('MCP-REQ-001: the in-process server lists the four read-only, closed-world tools', function () {
    $list = PoemServer::tools();
    $list->assertRegistered([GetPoemByNumber::class, GetPoemByGanzhi::class, ValidatePoems::class, ListUnreviewedPoems::class]);
    $tools = collect((fn () => $this->items)->call($list))->keyBy('name');

    expect($tools->keys()->all())->toBe(MCP_TOOLS);
    foreach ($tools as $tool) {
        expect($tool['annotations'])->toMatchArray(['readOnlyHint' => true, 'idempotentHint' => true, 'openWorldHint' => false]);
    }
});

it('MCP-REQ-002: oracle-poems is only a local server; the website has no MCP endpoint and laravel/mcp is dev-only', function () {
    $registrar = app(Registrar::class);

    expect($registrar->getLocalServer('oracle-poems'))->not->toBeNull()
        ->and(array_keys($registrar->servers()))->toBe(['oracle-poems']);

    $mcpRoutes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_contains((string) $route->getActionName(), 'Laravel\\Mcp') || str_contains($route->uri(), 'mcp'))
        ->map(fn ($route) => $route->uri())
        ->values()
        ->all();
    expect($mcpRoutes)->toBe([]);

    $source = repoFile('routes/ai.php');
    expect($source)->toContain("Mcp::local('oracle-poems', PoemServer::class)")
        ->and($source)->not->toContain('Mcp::web')
        ->and($source)->not->toContain('oauthRoutes');

    $composer = repoJson('composer.json');
    expect($composer['require'])->not->toHaveKey('laravel/mcp')
        ->and($composer['require-dev'])->toHaveKey('laravel/mcp');
});

it('MCP-REQ-003: the README documents the oracle-poems entry for .kiro/settings/mcp.json', function () {
    $readme = repoFile('README.md');
    $section = str($readme)->after('## 開發用 MCP server')->before("\n## ")->toString();

    expect($readme)->toContain('## 開發用 MCP server')
        ->and($section)->toContain('.kiro/settings/mcp.json')
        ->and($section)->toContain('php artisan mcp:start oracle-poems');

    preg_match('/```json\n(.*?)```/s', $section, $match);
    expect($match)->not->toBeEmpty('the section needs a ```json block');

    $entry = json_decode('{'.$match[1].'}', true, flags: JSON_THROW_ON_ERROR)['oracle-poems'];
    expect($entry['command'])->toBe('php')
        ->and($entry['args'])->toBe(['artisan', 'mcp:start', 'oracle-poems'])
        ->and($entry['autoApprove'])->toBe(MCP_TOOLS);
});

// ---------------------------------------------------------------------------
// Requirement 2: poem lookup
// ---------------------------------------------------------------------------

it('MCP-REQ-004: get-poem-by-number returns exactly the PoemResource fields plus published, for all 60 poems', function () {
    $catalog = new PoemCatalog(new PoemValidator);

    foreach (range(1, 60) as $n) {
        expect(mcpOk('get-poem-by-number', ['number' => $n]))->toBe(mcpExpected($catalog, $n));
    }

    expect(mcpOk('get-poem-by-number', ['number' => 1])['published'])->toBeTrue();
});

it('MCP-REQ-004: drafts and pending poems are returned too, and edits show up without a restart', function () {
    $data = mcpWithUnpublished(mcpRealData(), pending: 5, draft: 9);
    $dir = mcpUseFixture($data);
    $catalog = new PoemCatalog(new PoemValidator, $dir);

    $pending = mcpOk('get-poem-by-number', ['number' => 5]);
    $draft = mcpOk('get-poem-by-number', ['number' => 9]);

    expect($pending)->toBe(mcpExpected($catalog, 5))
        ->and($pending['published'])->toBeFalse()
        ->and($pending['lines'])->toBeNull()
        ->and($draft)->toBe(mcpExpected($catalog, 9))
        ->and($draft['published'])->toBeFalse()
        ->and($draft['lines'])->toBe($data['poems'][8]['lines']);

    // The same PoemCatalog instance (a singleton in a long-running server) sees an edited file on the next call.
    $catalogInUse = app(PoemCatalog::class);
    $data['poems'][8]['explanation']['en'] = 'Edited while the server runs.';
    file_put_contents("{$dir}/liushi-jiazi.json", json_encode($data, JSON_UNESCAPED_UNICODE));

    expect(mcpOk('get-poem-by-number', ['number' => 9])['explanation']['en'])->toBe('Edited while the server runs.')
        ->and(app(PoemCatalog::class))->toBe($catalogInUse);
});

it('MCP-REQ-005: get-poem-by-ganzhi matches get-poem-by-number for every number, ignoring surrounding whitespace', function () {
    foreach (range(1, 60) as $n) {
        $ganzhi = (new Stick($n))->ganzhi();
        expect(mcpOk('get-poem-by-ganzhi', ['ganzhi' => $ganzhi]))->toBe(mcpOk('get-poem-by-number', ['number' => $n]));
    }

    $whitespace = [' ', "\t", "\n", "\r", "\x0B"];
    $pad = function (SeededRandomSource $rng) use ($whitespace): string {
        $s = '';
        for ($i = $rng->int(0, 3); $i > 0; $i--) {
            $s .= mcpPick($rng, $whitespace);
        }

        return $s;
    };

    Property::forAll(
        fn (SeededRandomSource $rng) => [$n = $rng->int(1, 60), $pad($rng).(new Stick($n))->ganzhi().$pad($rng)],
        fn (int $n, string $ganzhi) => mcpOk('get-poem-by-ganzhi', ['ganzhi' => $ganzhi]) === mcpOk('get-poem-by-number', ['number' => $n]),
        runs: 200,
    );
});

it('MCP-REQ-006: get-poem-by-number turns any non-integer or out-of-range number into a tool error', function () {
    $generators = [
        'missing' => fn ($rng) => [],
        'numeric string' => fn ($rng) => ['number' => (string) $rng->int(1, 60)],
        'padded string' => fn ($rng) => ['number' => ' '.$rng->int(1, 60)],
        'word' => fn ($rng) => ['number' => mcpPick($rng, ['one', '第一首', '', 'abc', '1e1'])],
        'float' => fn ($rng) => ['number' => $rng->int(1, 60) + mcpPick($rng, [0.0, 0.5, 0.25])],
        'bool' => fn ($rng) => ['number' => $rng->int(0, 1) === 1],
        'null' => fn ($rng) => ['number' => null],
        'array' => fn ($rng) => ['number' => mcpPick($rng, [[], [$rng->int(1, 60)], ['number' => 1]])],
        'zero' => fn ($rng) => ['number' => 0],
        'above' => fn ($rng) => ['number' => $rng->int(61, 10_000)],
        'negative' => fn ($rng) => ['number' => -$rng->int(1, 10_000)],
        'huge' => fn ($rng) => ['number' => PHP_INT_MAX - $rng->int(0, 1000)],
    ];
    $kinds = array_keys($generators);

    Property::forAll(
        function (SeededRandomSource $rng) use ($generators, $kinds) {
            $kind = mcpPick($rng, $kinds);
            $arguments = $generators[$kind]($rng);
            if ($rng->int(0, 3) === 0) {
                $arguments['set'] = PoemCatalog::DEFAULT_SET;
            }

            return [$kind, $arguments];
        },
        fn (string $kind, array $arguments) => mcpIsToolError(mcpCall('get-poem-by-number', $arguments), GetPoemByNumber::NUMBER_MESSAGE),
        runs: 300,
    );
});

it('MCP-REQ-007: get-poem-by-ganzhi turns anything but one of the 60 stem-branches into a tool error with examples', function () {
    $legal = GetPoemByGanzhi::numbers();
    $han = [...Stick::STEMS, ...Stick::YANG_BRANCHES, ...Stick::YIN_BRANCHES, '龍', '籤', '天', '福', '首'];

    $generators = [
        'missing' => fn ($rng) => [],
        'not a string' => fn ($rng) => ['ganzhi' => mcpPick($rng, [$rng->int(1, 60), true, false, null, [], ['甲子'], 1.5])],
        'random han' => function ($rng) use ($han) {
            $s = '';
            for ($i = $rng->int(0, 4); $i > 0; $i--) {
                $s .= mcpPick($rng, $han);
            }

            return ['ganzhi' => $s];
        },
        'stem with wrong-parity branch' => function ($rng) {
            $stem = $rng->int(0, 9);
            $branches = $stem % 2 === 0 ? Stick::YIN_BRANCHES : Stick::YANG_BRANCHES;

            return ['ganzhi' => Stick::STEMS[$stem].mcpPick($rng, $branches)];
        },
        'reversed' => fn ($rng) => ['ganzhi' => implode('', array_reverse(mb_str_split((new Stick($rng->int(1, 60)))->ganzhi())))],
        'extra char' => fn ($rng) => ['ganzhi' => (new Stick($rng->int(1, 60)))->ganzhi().mcpPick($rng, $han)],
        'ascii' => fn ($rng) => ['ganzhi' => mcpPick($rng, ['jiazi', 'jia zi', '1', 'A1', ' ', "\t", 'null'])],
        'full-width space' => fn ($rng) => ['ganzhi' => "\u{3000}".(new Stick($rng->int(1, 60)))->ganzhi()],
    ];
    $kinds = array_keys($generators);

    Property::forAll(
        function (SeededRandomSource $rng) use ($generators, $kinds, $legal) {
            do {
                $kind = mcpPick($rng, $kinds);
                $arguments = $generators[$kind]($rng);
                $value = $arguments['ganzhi'] ?? null;
            } while (is_string($value) && isset($legal[trim($value)]));

            return [$kind, $arguments];
        },
        fn (string $kind, array $arguments) => mcpIsToolError(mcpCall('get-poem-by-ganzhi', $arguments), '甲子 (No. 1)', '乙丑 (No. 7)'),
        runs: 300,
    );

    // The examples named in the requirement.
    foreach (['甲丑', '子甲', '甲', '甲子子'] as $bad) {
        expect(mcpIsToolError(mcpCall('get-poem-by-ganzhi', ['ganzhi' => $bad]), GetPoemByGanzhi::GANZHI_MESSAGE))->toBeTrue($bad);
    }
});

// ---------------------------------------------------------------------------
// Requirement 3: sets and file state
// ---------------------------------------------------------------------------

it('MCP-REQ-008: tools use the given set and default to liushi-jiazi', function () {
    $real = mcpRealData();
    $dir = mcpUseFixture($real);
    $other = $real;
    $other['set'] = 'test-set';
    $other['poems'][0]['explanation']['en'] = 'Only in the test set.';
    file_put_contents("{$dir}/test-set.json", json_encode($other, JSON_UNESCAPED_UNICODE));

    expect(mcpOk('get-poem-by-number', ['number' => 1])['explanation']['en'])->not->toBe('Only in the test set.')
        ->and(mcpOk('get-poem-by-number', ['number' => 1, 'set' => 'test-set'])['explanation']['en'])->toBe('Only in the test set.')
        ->and(mcpOk('get-poem-by-ganzhi', ['ganzhi' => '甲子', 'set' => 'test-set'])['explanation']['en'])->toBe('Only in the test set.')
        ->and(mcpOk('get-poem-by-number', ['number' => 1, 'set' => null]))->toBe(mcpOk('get-poem-by-number', ['number' => 1]))
        ->and(mcpOk('validate-poems')['set'])->toBe('liushi-jiazi')
        ->and(mcpOk('validate-poems', ['set' => 'test-set'])['set'])->toBe('test-set')
        ->and(mcpOk('list-unreviewed-poems', ['set' => 'test-set'])['set'])->toBe('test-set');
});

it('MCP-REQ-008: a bad or unknown set name is a tool error for every tool', function (mixed $set) {
    $calls = [
        'get-poem-by-number' => ['number' => 1],
        'get-poem-by-ganzhi' => ['ganzhi' => '甲子'],
        'validate-poems' => [],
        'list-unreviewed-poems' => [],
    ];

    foreach ($calls as $tool => $arguments) {
        expect(mcpIsToolError(mcpCall($tool, [...$arguments, 'set' => $set])))->toBeTrue("{$tool} with set ".var_export($set, true));
    }
})->with([
    'path traversal' => '../../.env',
    'upper case' => 'Liushi-Jiazi',
    'space' => 'liushi jiazi',
    'dot' => 'liushi-jiazi.json',
    'empty' => '',
    'unknown' => 'guanyin-100',
    'integer' => 5,
    'array' => [['liushi-jiazi']],
]);

it('MCP-REQ-008: lookups on a file that fails the validator are tool errors that point to validate-poems', function () {
    $data = mcpRealData();
    $data['poems'][2]['ganzhi'] = '甲子';
    $data['poems'][3]['lines'][0] = '短句';
    $dir = mcpUseFixture($data);

    foreach ([['get-poem-by-number', ['number' => 1]], ['get-poem-by-ganzhi', ['ganzhi' => '甲子']]] as [$tool, $arguments]) {
        expect(mcpIsToolError(mcpCall($tool, $arguments), 'validate-poems', 'poem 3: ganzhi must be 甲辰', 'poem 4: line 1'))->toBeTrue($tool);
    }

    // validate-poems itself reports the same problems as data, not as a tool error.
    expect(mcpOk('validate-poems')['valid'])->toBeFalse();

    // Broken JSON is a tool error everywhere.
    file_put_contents("{$dir}/liushi-jiazi.json", '{"poems": [');
    foreach (MCP_TOOLS as $tool) {
        $arguments = match ($tool) {
            'get-poem-by-number' => ['number' => 1],
            'get-poem-by-ganzhi' => ['ganzhi' => '甲子'],
            default => [],
        };
        expect(mcpIsToolError(mcpCall($tool, $arguments), 'not a valid JSON object'))->toBeTrue($tool);
    }
});

// ---------------------------------------------------------------------------
// Requirement 4: validation and review progress
// ---------------------------------------------------------------------------

it('MCP-REQ-009: validate-poems reports exactly the PoemValidator errors and the right counts for any corrupted file', function () {
    $real = mcpRealData();
    $dir = mcpUseFixture($real);
    $validator = new PoemValidator;

    $corruptions = [
        'number' => function (array &$poems, $rng) {
            $i = $rng->int(0, count($poems) - 1);
            $poems[$i]['number'] = mcpPick($rng, [0, 61, $i + 2, '1', null]);
        },
        'ganzhi' => function (array &$poems, $rng) {
            $poems[$rng->int(0, count($poems) - 1)]['ganzhi'] = mcpPick($rng, ['甲丑', '子甲', '', null]);
        },
        'status' => function (array &$poems, $rng) {
            $poems[$rng->int(0, count($poems) - 1)]['status'] = mcpPick($rng, ['pending', 'draft', 'done', null]);
        },
        'drop line' => function (array &$poems, $rng) {
            $i = $rng->int(0, count($poems) - 1);
            if (is_array($poems[$i]['lines'] ?? null)) {
                array_pop($poems[$i]['lines']);
            }
        },
        'six-character line' => function (array &$poems, $rng) {
            $i = $rng->int(0, count($poems) - 1);
            if (is_array($poems[$i]['lines'] ?? null) && $poems[$i]['lines'] !== []) {
                $poems[$i]['lines'][0] = mb_substr((string) $poems[$i]['lines'][0], 0, 6);
            }
        },
        'three-line translation' => function (array &$poems, $rng) {
            $i = $rng->int(0, count($poems) - 1);
            if (is_array($poems[$i]['translation']['en'] ?? null)) {
                $poems[$i]['translation']['en'] = array_slice($poems[$i]['translation']['en'], 0, 3);
            }
        },
        'reviewed string' => function (array &$poems, $rng) {
            $poems[$rng->int(0, count($poems) - 1)]['reviewed'] = mcpPick($rng, ['yes', 'true', 1, null]);
        },
        'God' => function (array &$poems, $rng) {
            $i = $rng->int(0, count($poems) - 1);
            $poems[$i]['explanation']['en'] = 'God says it will be fine. '.($poems[$i]['explanation']['en'] ?? '');
        },
        'delete poem' => function (array &$poems, $rng) {
            array_splice($poems, $rng->int(0, count($poems) - 1), 1);
        },
    ];
    $kinds = array_keys($corruptions);

    Property::forAll(
        function (SeededRandomSource $rng) use ($real, $corruptions, $kinds) {
            $data = $real;
            $applied = [];
            for ($k = $rng->int(1, 4); $k > 0; $k--) {
                $kind = mcpPick($rng, $kinds);
                $corruptions[$kind]($data['poems'], $rng);
                $applied[] = $kind;
            }

            return [$applied, $data];
        },
        function (array $applied, array $data) use ($dir, $validator) {
            file_put_contents("{$dir}/liushi-jiazi.json", json_encode($data, JSON_UNESCAPED_UNICODE));
            $report = mcpOk('validate-poems');
            $errors = $validator->errors(mcpJson($data));

            $poems = array_values(array_filter($data['poems'], 'is_array'));
            $status = fn (string $s) => count(array_filter($poems, fn ($p) => ($p['status'] ?? null) === $s));

            expect($report)->toBe([
                'set' => 'liushi-jiazi',
                'valid' => $errors === [],
                'pending' => $status('pending'),
                'draft' => $status('draft'),
                'published' => $status('published'),
                'unreviewed' => count(array_filter($poems, fn ($p) => ($p['reviewed'] ?? null) !== true)),
                'errors' => $errors,
            ]);
        },
        runs: 200,
    );

    // The untouched real file is valid.
    file_put_contents("{$dir}/liushi-jiazi.json", json_encode($real, JSON_UNESCAPED_UNICODE));
    expect(mcpOk('validate-poems'))->toMatchArray(['valid' => true, 'errors' => [], 'published' => 60]);
});

it('MCP-REQ-010: list-unreviewed-poems lists exactly the poems whose reviewed is not true, in number order', function () {
    $real = mcpRealData();
    $dir = mcpUseFixture($real);

    Property::forAll(
        function (SeededRandomSource $rng) use ($real) {
            $poems = $real['poems'];
            foreach ($poems as $i => $poem) {
                $flag = mcpPick($rng, [true, true, false, false, 'true', 1, null, 'missing']);
                if ($flag === 'missing') {
                    unset($poems[$i]['reviewed']);
                } else {
                    $poems[$i]['reviewed'] = $flag;
                }
            }
            if ($rng->int(0, 1) === 1) {
                for ($i = count($poems) - 1; $i > 0; $i--) {
                    $j = $rng->int(0, $i);
                    [$poems[$i], $poems[$j]] = [$poems[$j], $poems[$i]];
                }
            }

            return [[...$real, 'poems' => $poems]];
        },
        function (array $data) use ($dir) {
            file_put_contents("{$dir}/liushi-jiazi.json", json_encode($data, JSON_UNESCAPED_UNICODE));

            $expected = [];
            foreach (range(1, 60) as $n) {
                $poem = collect($data['poems'])->firstWhere('number', $n);
                if (($poem['reviewed'] ?? null) !== true) {
                    $expected[] = ['number' => $n, 'ganzhi' => (new Stick($n))->ganzhi(), 'status' => $poem['status']];
                }
            }

            expect(mcpOk('list-unreviewed-poems'))->toBe(['set' => 'liushi-jiazi', 'count' => count($expected), 'poems' => $expected]);
        },
        runs: 200,
    );
});

// ---------------------------------------------------------------------------
// Requirement 5: read-only
// ---------------------------------------------------------------------------

it('MCP-REQ-011: no sequence of tool calls changes any file under resources/poems/', function () {
    $before = mcpPoemHashes();
    expect($before)->not->toBeEmpty();

    $argumentPool = [
        'get-poem-by-number' => fn ($rng) => mcpPick($rng, [['number' => $rng->int(-5, 70)], ['number' => (string) $rng->int(1, 60)], [], ['number' => 1, 'set' => '../../.env']]),
        'get-poem-by-ganzhi' => fn ($rng) => mcpPick($rng, [['ganzhi' => (new Stick($rng->int(1, 60)))->ganzhi()], ['ganzhi' => '甲丑'], ['ganzhi' => 5], ['ganzhi' => '甲子', 'set' => 'nope']]),
        'validate-poems' => fn ($rng) => mcpPick($rng, [[], ['set' => 'liushi-jiazi'], ['set' => '../poems/liushi-jiazi'], ['set' => 'imports']]),
        'list-unreviewed-poems' => fn ($rng) => mcpPick($rng, [[], ['set' => 'liushi-jiazi'], ['set' => 'translations'], ['set' => 7]]),
    ];

    Property::forAll(
        function (SeededRandomSource $rng) use ($argumentPool) {
            $calls = [];
            for ($k = $rng->int(1, 10); $k > 0; $k--) {
                $tool = mcpPick($rng, MCP_TOOLS);
                $calls[] = [$tool, $argumentPool[$tool]($rng)];
            }

            return [$calls];
        },
        function (array $calls) use ($before) {
            foreach ($calls as [$tool, $arguments]) {
                mcpCall($tool, $arguments);
            }

            return mcpPoemHashes() === $before;
        },
        runs: 100,
    );
});

arch('MCP-REQ-011: App\Mcp never writes files, touches the database or makes HTTP calls')
    ->expect('App\Mcp')
    ->not->toUse([
        PoemFile::class,
        'file_put_contents', 'fopen', 'fwrite', 'unlink', 'rename', 'copy', 'touch', 'mkdir', 'rmdir',
        'Illuminate\Support\Facades\DB',
        'Illuminate\Support\Facades\File',
        'Illuminate\Support\Facades\Storage',
        'Illuminate\Support\Facades\Http',
        'Illuminate\Database',
        'Illuminate\Http\Client',
    ]);
