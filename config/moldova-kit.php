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

        // Seconds before asking again for a day that may still get new rates.
        'refresh_after' => 3600,

        // Seconds to leave BNM alone after a failure.
        'retry_after' => 60,
    ],

];
