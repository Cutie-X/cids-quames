<?php

return [
    'initial_accounts' => [
        'head_quames' => [
            'name' => env('CIDS_HEAD_QUAMES_NAME'),
            'email' => env('CIDS_HEAD_QUAMES_EMAIL'),
            'password' => env('CIDS_HEAD_QUAMES_PASSWORD'),
        ],
        'assistant_quames' => [
            'name' => env('CIDS_ASSISTANT_QUAMES_NAME'),
            'email' => env('CIDS_ASSISTANT_QUAMES_EMAIL'),
            'password' => env('CIDS_ASSISTANT_QUAMES_PASSWORD'),
            'program' => env('CIDS_ASSISTANT_QUAMES_PROGRAM'),
        ],
    ],
];
