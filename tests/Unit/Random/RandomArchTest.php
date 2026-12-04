<?php

// Spec: .kiro/specs/rng-engine/requirements.md — nothing may bypass RandomSource

arch('RNG-REQ-007: only App\Domain\Random calls PHP random functions')
    ->expect('App')
    ->not->toUse(['rand', 'mt_rand', 'random_int', 'random_bytes', 'array_rand', 'shuffle', 'str_shuffle', 'lcg_value', 'mt_srand', 'srand'])
    ->ignoring('App\Domain\Random');

arch('RNG-REQ-007: only App\Domain\Random uses Random\Randomizer')
    ->expect('App')
    ->not->toUse('Random\Randomizer')
    ->ignoring('App\Domain\Random');

arch('RNG-REQ-006: production code never uses a seedable engine')
    ->expect('App')
    ->not->toUse(['Random\Engine\Mt19937', 'Random\Engine\PcgOneseq128XslRr64', 'Random\Engine\Xoshiro256StarStar']);
