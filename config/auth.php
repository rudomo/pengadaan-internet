<?php

return [
    'defaults' => ['guard' => 'participant'],

    'guards' => [
        'participant' => ['driver' => 'session', 'provider' => 'participants'],
        'admin' => ['driver' => 'session', 'provider' => 'admins'],
    ],

    'providers' => [
        'participants' => ['driver' => 'eloquent', 'model' => App\Models\Participant::class],
        'admins' => ['driver' => 'eloquent', 'model' => App\Models\Admin::class],
    ],
];
