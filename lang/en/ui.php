<?php

// i18n spec: interface copy. Keys and :placeholders must match lang/zh_TW/ui.php (I18N-REQ-005).
// The subject is always "The gods" (D-10, I18N-REQ-007).

return [
    'app' => [
        'title' => 'Oracle Sticks',
        'tagline' => 'A 3,000-year-old random number generator from Taiwan’s temples. Hold a question in your heart, draw a stick, and let the moon blocks confirm it.',
    ],
    'locale' => [
        'label' => 'Language',
        'en' => 'English',
        'zh_TW' => '繁體中文',
        'switch' => 'Switch',
    ],
    'scene' => [
        'no_webgl' => '3D could not start in this browser. Everything else still works.',
    ],
    'ritual' => [
        'start' => 'Begin',
        'meditate_title' => 'Hold your question in your heart',
        'meditate_body' => 'Do not type it. Think of it clearly, then press the button when you are ready.',
        'ready' => 'I’m ready',
        'drawing' => 'Shaking the sticks…',
        'drawn' => 'Stick No. :number has fallen',
        'attempt' => 'Draw :draw of :max',
        'stick' => 'Stick No. :number',
        'throw_hint' => 'Tap to throw the moon blocks',
        'throw_again' => 'Throw again',
        'read' => 'Get your poem slip',
        'redraw' => 'Draw again',
        'leave' => 'Leave',
        'finding' => 'Finding poem slip No. :number…',
    ],
    'outcome' => [
        'sheng' => [
            'title' => 'The gods say OK.',
            'body' => 'One flat, one round. This is your stick.',
        ],
        'xiao' => [
            'title' => 'The gods laugh.',
            'body' => 'They smile and say nothing. Draw again with a clear heart.',
        ],
        'yin' => [
            'title' => 'The gods say no.',
            'body' => 'Not this stick, or not this time.',
        ],
        'li' => [
            'title' => 'The gods are here.',
            'body' => 'A block stands on its edge, a rare sign of their presence. Throw again to hear their answer.',
        ],
    ],
    'exhausted' => [
        'title' => 'Not meant to be today',
        'body' => 'The gods did not confirm a stick after three draws. Please come back tomorrow.',
        'retry' => 'Retry',
    ],
    'poem' => [
        'show_english' => 'Show English translation',
        'hide_english' => 'Hide English',
        'translation' => 'Translation',
        'meaning' => 'Meaning',
        'reading' => '解籤',
    ],
    'share' => [
        'title' => 'Keep this fortune',
        'name_placeholder' => 'Your name (optional)',
        'create_link' => 'Create my link',
        'link_ready' => 'Your link:',
        'home' => 'Back to start',
        'page_title' => ':name’s fortune',
        'page_title_anonymous' => 'A fortune',
        'drew' => ':name drew this stick',
        'someone' => 'Someone',
        'draw_your_own' => 'Draw your own stick',
    ],
];
