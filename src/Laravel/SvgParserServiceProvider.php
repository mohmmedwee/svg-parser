<?php

declare(strict_types=1);

namespace Mohmmedwee\SvgParser\Laravel;

use Mohmmedwee\SvgParser\Flip\LayoutFlipper;
use Mohmmedwee\SvgParser\Text\TextExtractor;
use Mohmmedwee\SvgParser\Text\TextTranslator;
use Illuminate\Support\ServiceProvider;

final class SvgParserServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/svg-parser.php', 'svg-parser');

        $this->app->singleton(TextExtractor::class);
        $this->app->singleton(TextTranslator::class);
        $this->app->singleton(LayoutFlipper::class);

        $this->app->singleton('svg-parser', function ($app) {
            return new SvgParserManager(
                $app->make(TextExtractor::class),
                $app->make(TextTranslator::class),
                $app->make(LayoutFlipper::class),
                (string) $app['config']->get('svg-parser.default_flip_direction', 'rtl'),
            );
        });

        $this->app->alias('svg-parser', SvgParserManager::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/svg-parser.php' => config_path('svg-parser.php'),
            ], 'svg-parser-config');
        }
    }
}
