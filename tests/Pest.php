<?php

use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests boot the Laravel application through Tests\TestCase.
| Unit tests stay framework-free and use Pest's default test case.
|
*/

pest()->extend(TestCase::class)->in('Feature');

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

/** Absolute path inside the repository root. */
function repoPath(string $path = ''): string
{
    return dirname(__DIR__).($path === '' ? '' : DIRECTORY_SEPARATOR.$path);
}

/** Contents of a file in the repository. */
function repoFile(string $path): string
{
    return file_get_contents(repoPath($path));
}

/** Decoded JSON file in the repository. */
function repoJson(string $path): array
{
    return json_decode(repoFile($path), true, flags: JSON_THROW_ON_ERROR);
}
