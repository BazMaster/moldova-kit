<?php

declare(strict_types=1);

namespace BazMaster\MoldovaKit\Laravel;

use BazMaster\MoldovaKit\Laravel\Console\RatesCommand;
use BazMaster\MoldovaKit\Rates\Bnm;
use BazMaster\MoldovaKit\Rates\BnmClient;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class MoldovaKitServiceProvider extends ServiceProvider
{
    private const string CONFIG = __DIR__.'/../../config/moldova-kit.php';

    private const string LANG = __DIR__.'/../../lang';

    public function register(): void
    {
        $this->mergeConfigFrom(self::CONFIG, 'moldova-kit');

        $this->app->bind(BnmClient::class, function (Application $app): BnmClient {
            $config = $app->make(Config::class);
            $timeout = $config->integer('moldova-kit.bnm.timeout', 5);

            return new BnmClient(
                new Client(['timeout' => $timeout, 'connect_timeout' => $timeout]),
                new HttpFactory,
                $config->string('moldova-kit.bnm.endpoint', BnmClient::ENDPOINT),
            );
        });

        $this->app->bind(Bnm::class, function (Application $app): Bnm {
            $config = $app->make(Config::class);
            $store = $config->get('moldova-kit.bnm.cache_store');

            return new Bnm(
                $app->make(BnmClient::class),
                // An empty line in .env gives '' and means the default store too.
                $app->make(CacheFactory::class)->store(is_string($store) && $store !== '' ? $store : null),
                new LaravelClock,
                $config->integer('moldova-kit.bnm.retry_after', 60),
            );
        });
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(self::LANG, 'moldova-kit');

        if ($this->app->runningInConsole()) {
            $this->commands([RatesCommand::class]);
            $this->publishes([self::CONFIG => $this->app->configPath('moldova-kit.php')], 'moldova-kit-config');
            $this->publishes([self::LANG => $this->app->langPath('vendor/moldova-kit')], 'moldova-kit-lang');
        }
    }
}
