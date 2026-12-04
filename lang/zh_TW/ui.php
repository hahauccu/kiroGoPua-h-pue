<?php

// i18n spec: interface copy. Keys and :placeholders must match lang/en/ui.php (I18N-REQ-005).

return [
    'app' => [
        'title' => '求籤',
        'tagline' => '台灣廟宇三千年的隨機數產生器。把問題放在心中，抽一支籤，再讓筊杯確認。',
    ],
    'locale' => [
        'label' => '語言',
        'en' => 'English',
        'zh_TW' => '繁體中文',
        'switch' => '切換',
    ],
    'scene' => [
        'no_webgl' => '這個瀏覽器無法顯示 3D 畫面，其他功能仍可使用。',
    ],
    'ritual' => [
        'start' => '開始',
        'meditate_title' => '請在心中默想你要問的問題',
        'meditate_body' => '不用輸入。把問題想清楚，準備好後按下按鈕。',
        'ready' => '想好了',
        'drawing' => '搖籤中…',
        'drawn' => '抽到第 :number 首',
        'attempt' => '第 :draw / :max 次抽籤',
        'stick' => '第 :number 首',
        'throw_hint' => '點一下畫面擲筊',
        'throw_again' => '再擲一次',
        'read' => '去拿籤詩',
        'redraw' => '重抽',
        'leave' => '離開',
        'finding' => '正在籤櫃找第 :number 首…',
    ],
    'outcome' => [
        'sheng' => [
            'title' => '聖筊：神明應允',
            'body' => '一平一凸，就是這支籤。',
        ],
        'xiao' => [
            'title' => '笑筊：神明笑而不答',
            'body' => '也許心裡已有答案。靜下心，再抽一次。',
        ],
        'yin' => [
            'title' => '陰筊：神明不允',
            'body' => '不是這支籤，或時機未到。',
        ],
        'li' => [
            'title' => '立筊：神明顯靈',
            'body' => '筊杯立起，極為罕見。再擲一次，聽神明的回答。',
        ],
    ],
    'exhausted' => [
        'title' => '今日緣分未到',
        'body' => '三次抽籤都沒有得到聖筊，建議明天再來。',
        'retry' => '重試',
    ],
    'poem' => [
        'show_english' => '看英文翻譯',
        'hide_english' => '收起英文',
        'translation' => '英文翻譯',
        'meaning' => '英文解釋',
        'reading' => '解籤',
    ],
    'share' => [
        'title' => '保存這支籤',
        'name_placeholder' => '你的姓名（選填）',
        'create_link' => '產生專屬連結',
        'link_ready' => '你的專屬連結：',
        'home' => '回到首頁',
        'page_title' => ':name 的籤',
        'page_title_anonymous' => '一支籤',
        'drew' => ':name 抽到這支籤',
        'someone' => '有人',
        'draw_your_own' => '我也要抽籤',
    ],
];
