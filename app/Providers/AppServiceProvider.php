<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Loading a relation row by row is an error while developing and
        // testing, so a slow list is caught before it ships.
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
