<?php

namespace R3ch1\FeatureFlags;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Pennant\Feature;
use R3ch1\FeatureFlags\Console\SyncFeatureFlagsCommand;
use R3ch1\FeatureFlags\Http\Middleware\ValidateFeatureFlagsKey;
use R3ch1\FeatureFlags\Models\FeatureFlag;

class FeatureFlagsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/feature-flags.php', 'feature-flags');
    }

    public function boot(): void
    {
        // Config publicável (consumidor define suas flags / URLs por env).
        $this->publishes([
            __DIR__ . '/../config/feature-flags.php' => config_path('feature-flags.php'),
        ], 'feature-flags-config');

        // Migration da tabela feature_flags (zero-config: roda no migrate da app).
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        // Middleware de auth serviço-a-serviço (shared secret).
        $this->app['router']->aliasMiddleware('feature-flags.key', ValidateFeatureFlagsKey::class);

        $this->registerRoutes();
        $this->defineFeatures();

        if ($this->app->runningInConsole()) {
            $this->commands([SyncFeatureFlagsCommand::class]);
        }
    }

    /**
     * Registra as rotas REST do package sob o prefixo/middleware configurados.
     *
     * O registro é diferido para depois do boot da app: assim as rotas da app
     * (ex: uma feature-flags/demo própria) têm precedência sobre o coringa
     * feature-flags/{key} deste package, em vez de serem capturadas por ele.
     */
    protected function registerRoutes(): void
    {
        $this->app->booted(function () {
            Route::group([
                'prefix'     => config('feature-flags.route_prefix', 'api'),
                'middleware' => config('feature-flags.route_middleware', 'api'),
            ], function () {
                $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
            });
        });
    }

    /**
     * Registra cada flag conhecida no Pennant.
     *
     * A lista vem do FeatureDiscovery: classes auto-descobertas em app/Features/
     * (resolvers custom) mescladas com as flags declaradas na config.
     *
     *   'chave' => null          -> lê direto a tabela feature_flags
     *   'chave' => Resolver::class -> delega para o resolver custom (resolve(): bool)
     */
    protected function defineFeatures(): void
    {
        foreach (FeatureDiscovery::all() as $key => $resolver) {
            Feature::define($key, function () use ($key, $resolver) {
                if (is_string($resolver) && $resolver !== '' && class_exists($resolver)) {
                    return (bool) app($resolver)->resolve();
                }

                return (bool) FeatureFlag::query()->where('key', $key)->value('enabled');
            });
        }
    }
}
