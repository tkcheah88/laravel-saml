<?php

namespace KnightSwarm\LaravelSaml;

use Illuminate\Support\ServiceProvider;
use KnightSwarm\LaravelSaml\Saml\SamlBoot;

class LaravelSamlServiceProvider extends ServiceProvider
{
    /**
     * Indicates if loading of the provider is deferred.
     */
    protected bool $defer = false;

    /**
     * Bootstrap the application events.
     */
    public function boot(): void
    {
        $configPath = dirname(__DIR__, 2) . '/config/saml.php';
        $routesPath = dirname(__DIR__, 2) . '/routes.php';

        if (file_exists($configPath)) {
            $this->mergeConfigFrom($configPath, 'laravel-saml');
            $this->publishes([
                $configPath => config_path('laravel-saml.php'),
            ], 'config');
        }

        if (file_exists($routesPath)) {
            include $routesPath;
        }
    }

    /**
     * Register the service provider.
     */
    public function register(): void
    {
        $this->app->bind('SamlSpResolver', function ($app) {
            return new SamlSpResolver($app);
        });

        $this->app->bind('Saml', function ($app) {
            /** @var SamlSpResolver $spResolver */
            $spResolver = $app->make('SamlSpResolver');
            $samlBoot = new SamlBoot($spResolver->getSPName());

            return $samlBoot->getSimpleSaml();
        });
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array<int, string>
     */
    public function provides(): array
    {
        return [];
    }
}