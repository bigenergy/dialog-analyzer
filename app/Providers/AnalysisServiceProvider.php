<?php

namespace App\Providers;

use App\Analysis\Contracts\Detector;
use App\Analysis\DetectorRegistry;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class AnalysisServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DetectorRegistry::class, function (Application $app) {
            /** @var list<class-string<Detector>> $classes */
            $classes = config('analysis.detectors', []);

            return new DetectorRegistry(array_map(fn (string $class) => $app->make($class), $classes));
        });
    }
}
