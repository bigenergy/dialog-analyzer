<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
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

        $proxies = self::trustedProxies(config('app.trusted_proxies'));

        if ($proxies !== null) {
            TrustProxies::at($proxies);
        }
    }

    /**
     * «*» — любой адрес (контейнер доступен только через прокси), «a, b» — список адресов или подсетей.
     *
     * @return list<string>|'*'|null
     */
    public static function trustedProxies(mixed $value): array|string|null
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        if (trim($value) === '*') {
            return '*';
        }

        return array_values(array_filter(array_map('trim', explode(',', $value)), fn (string $ip) => $ip !== ''));
    }
}
