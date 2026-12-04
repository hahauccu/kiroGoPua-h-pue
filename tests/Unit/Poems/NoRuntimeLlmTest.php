<?php

// Spec: .kiro/specs/poem-content/requirements.md — CONT-REQ-012
// AI only runs at build time; the running app must never call an LLM service.

arch('CONT-REQ-012: app code does not use an HTTP client')
    ->expect('App')
    ->not->toUse(['Illuminate\Support\Facades\Http', 'Illuminate\Http\Client', 'GuzzleHttp', 'curl_init', 'curl_exec']);

it('CONT-REQ-012: app code mentions no LLM service endpoint', function () {
    $hosts = ['api.openai.com', 'api.anthropic.com', 'generativelanguage.googleapis.com', 'bedrock-runtime', 'openai', 'anthropic'];
    $found = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(repoPath('app'), FilesystemIterator::SKIP_DOTS)) as $file) {
        $source = strtolower((string) file_get_contents($file->getPathname()));
        foreach ($hosts as $host) {
            if (str_contains($source, $host)) {
                $found[] = basename($file->getPathname()).": {$host}";
            }
        }
    }

    expect($found)->toBe([]);
});
