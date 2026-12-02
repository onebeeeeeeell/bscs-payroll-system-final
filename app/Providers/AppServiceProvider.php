<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $production = $this->app->environment('production');

        if ($production) {
            URL::forceScheme('https');
        }

        // Para makita agad ang N+1 at sobrang select habang nagde-develop at nagte-test.
        // Naka-off sa production para hindi masira ang live na system.

        // Mag-throw kapag may relationship na na-lazy load (N+1): dapat eager load (with) ito.
        Model::preventLazyLoading(! $production);

        // Mag-throw kapag binasa ang column na hindi isinama sa select: dapat idagdag sa select kung kailangan.
        Model::preventAccessingMissingAttributes(! $production);
    }
}