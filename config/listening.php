<?php

return [

    'packs' => [
        'baby' => ['just had a baby', 'newborn'],
        'home' => ['bought a house', 'first home'],
        'loss' => ['lost my mom', 'lost my dad'],
        'business' => ['started my business', 'opened my shop'],
    ],

    'loss_phrases' => [
        'lost my mom',
        'lost my dad',
        'lost my mother',
        'lost my father',
        'passed away',
        'funeral',
    ],

    'sensitive_phrases' => [
        'in hospital',
    ],

    'reply_phrases' => [
        'baby' => [
            'we just had a baby',
            'i just had a baby',
            'i had just had a baby',
            'we had a baby',
            'i had a baby',
            'i gave birth',
            'our baby',
            'our newborn',
            'my newborn',
            'welcomed our baby',
            'welcomed our son',
            'welcomed our daughter',
            'our son was born',
            'our daughter was born',
            'my son was born',
            'my daughter was born',
        ],
        'home' => [
            'we bought a house',
            'i bought a house',
            'we bought a home',
            'bought our first house',
            'bought my first house',
            'bought our first home',
            'bought my first home',
            'our first home',
            'my first home',
            'closed on our house',
        ],
        'business' => [
            'started my business',
            'started my own business',
            'started our business',
            'opened my shop',
            'opened our shop',
            'opened my own shop',
            'opened my own business',
            'launched my business',
            'launched my own business',
        ],
        'loss' => [
            'lost my mom',
            'lost my mum',
            'lost my dad',
            'lost my mother',
            'lost my father',
            'my mom passed away',
            'my mum passed away',
            'my dad passed away',
            'my mother passed away',
            'my father passed away',
            'my mom died',
            'my mum died',
            'my dad died',
            'my mother died',
            'my father died',
        ],
    ],

    'search_limits' => [5, 10, 20, 50],

    'search_days' => [1, 3, 7, 30],

];
