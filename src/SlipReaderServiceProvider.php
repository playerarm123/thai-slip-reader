<?php

namespace Playerarm123\SlipReader;

use Illuminate\Support\ServiceProvider;
use Playerarm123\SlipReader\Config\ConfigRepositoryResolver;
use Playerarm123\SlipReader\Contracts\SlipConfigResolver;
use Playerarm123\SlipReader\Contracts\SlipDriver;

final class SlipReaderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/slip-reader.php', 'slip-reader');

        // แอปแบบ SaaS bind SlipConfigResolver ของตัวเองทับได้ใน provider ของแอป
        $this->app->bind(SlipConfigResolver::class, ConfigRepositoryResolver::class);

        // singleton ได้เพราะ manager ไม่เก็บ state ของ tenant
        $this->app->singleton(SlipReaderManager::class, fn ($app) => new SlipReaderManager($app));
        $this->app->alias(SlipReaderManager::class, SlipDriver::class);
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'slip-reader');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/slip-reader.php' => $this->app->configPath('slip-reader.php'),
            ], 'slip-reader-config');

            // Laravel 8 ยังไม่มี lang_path()
            $langPath = function_exists('lang_path')
                ? lang_path('vendor/slip-reader')
                : $this->app->resourcePath('lang/vendor/slip-reader');

            $this->publishes([
                __DIR__ . '/../lang' => $langPath,
            ], 'slip-reader-lang');
        }
    }
}
