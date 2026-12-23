<?php

declare(strict_types=1);

use BazMaster\MoldovaKit\Rates\BnmClient;

return [

    'bnm' => [
        'endpoint' => env('MOLDOVA_KIT_BNM_ENDPOINT', BnmClient::ENDPOINT),

        // Seconds to wait for an answer of BNM.
        'timeout' => 5,

        // Name of a cache store from config/cache.php. Null means the default store.
        'cache_store' => env('MOLDOVA_KIT_CACHE_STORE'),

        // Seconds to wait after a failure before asking for the same day again.
        'retry_after' => 60,
    ],

];
