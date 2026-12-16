<?php

namespace MHasnainJafri\Cpanel;

use Illuminate\Support\ServiceProvider;

/**
 * Laravel integration. Auto-discovered; nothing to register by hand.
 */
class CpanelServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/config.php' => $this->app->configPath('cpanel.php'),
            ], ['cpanel-config', 'config']);
        }
    }

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/config.php', 'cpanel');

        $this->app->singleton(Cpanel::class, function ($app) {
            $config = (array) $app['config']->get('cpanel', []);
            unset($config['whm']);

            return new Cpanel($config);
        });

        $this->app->singleton(Whm::class, function ($app) {
            return new Whm((array) $app['config']->get('cpanel.whm', []));
        });

        $this->app->alias(Cpanel::class, 'cpanel');
        $this->app->alias(Whm::class, 'whm');
    }

    /**
     * @return string[]
     */
    public function provides(): array
    {
        return [Cpanel::class, Whm::class, 'cpanel', 'whm'];
    }
}
