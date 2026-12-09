<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Вне продакшена ленивые загрузки отношений бросают исключение: N+1 видно сразу в тестах и при разработке.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
