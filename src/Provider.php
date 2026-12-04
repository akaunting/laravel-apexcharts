<?php

namespace Akaunting\Apexcharts;

use Akaunting\Apexcharts\Chart;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Compilers\BladeCompiler;

class Provider extends ServiceProvider
{
    /**
     * Register the application services.
     */
    public function register(): void
    {
        $this->app->alias(Chart::class, 'apexcharts');

        $this->mergeConfigFrom(__DIR__ . '/Config/apexcharts.php', 'apexcharts');
    }

    /**
     * When this method is apply we have all laravel providers and methods available
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/Views', 'apexcharts');

        $config = [__DIR__ . '/Config/apexcharts.php' => config_path('apexcharts.php')];
        $assets = [__DIR__ . '/Public' => public_path('vendor/apexcharts')];
        $views = [__DIR__ . '/Views' => resource_path('views/vendor/apexcharts')];

        // Separate tags, so assets can be updated without overwriting the config or views
        $this->publishes($config, 'apexcharts-config');
        $this->publishes($assets, 'apexcharts-assets');
        $this->publishes($views, 'apexcharts-views');

        // Config and assets are enough to start. Published views don't get the fixes of later versions.
        $this->publishes($config + $assets, 'apexcharts');

        $this->registerBladeDirectives();
    }

    public function registerBladeDirectives(): void
    {
        $this->callAfterResolving('blade.compiler', function (BladeCompiler $bladeCompiler) {
            $bladeCompiler->directive('apexchartsScripts', function ($expression) {
                return '{!! \Akaunting\Apexcharts\Chart::loadScript(' . $expression . ') !!}';
            });
        });
    }
}
