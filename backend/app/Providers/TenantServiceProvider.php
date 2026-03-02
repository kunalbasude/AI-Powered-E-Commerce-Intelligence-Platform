<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Service Provider: bind tenant services and register tenant context.
 */
class TenantServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(\App\Helpers\TenantContext::class);

        $this->app->singleton(\App\Services\TenantService::class, function ($app) {
            return new \App\Services\TenantService(
                $app->make(\App\Repositories\TenantRepository::class)
            );
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Resolve tenant from JWT on every authenticated request.
        // The TenantMiddleware handles the per-request resolution.
    }
}
