<?php

declare(strict_types=1);

namespace Igniter\Debugbar;

use Barryvdh\LaravelIdeHelper\IdeHelperServiceProvider;
use Clockwork\Support\Laravel\ClockworkServiceProvider;
use Fruitcake\LaravelDebugbar\Facades\Debugbar;
use Fruitcake\LaravelDebugbar\ServiceProvider;
use Igniter\Flame\Support\Facades\Igniter;
use Igniter\System\Classes\BaseExtension;
use Igniter\User\Facades\AdminAuth;
use Illuminate\Support\Facades\Event;
use Override;

/**
 * Debugbar Extension Information File
 */
class Extension extends BaseExtension
{
    /**
     * Register method, called when the extension is first registered.
     */
    #[Override]
    public function register(): void
    {
        if (!Igniter::hasDatabase()) {
            return;
        }

        $this->app->register(IdeHelperServiceProvider::class);
        $this->app->register(ServiceProvider::class);

        // Clockwork stores every request it profiles in full, which in long-running workers
        // such as Octane can run the worker out of memory, so it is only loaded outside them.
        if (!$this->runningInOctane()) {
            $this->app->register(ClockworkServiceProvider::class);
        }

        $this->mergeIdeHelperConfig();

        Event::listen('router.beforeRoute', function($url, $router): void {
            if (!AdminAuth::check()) {
                Debugbar::disable();
            }
        });
    }

    /**
     * Octane sets LARAVEL_OCTANE in the environment of its worker processes (FrankenPHP, Swoole, RoadRunner).
     */
    protected function runningInOctane(): bool
    {
        return (bool)env('LARAVEL_OCTANE', false);
    }

    protected function mergeIdeHelperConfig(): void
    {
        $config = $this->app['config'];

        $configPath = __DIR__.'/../config/ide-helper.php';
        $config->set('ide-helper', array_merge_deep(
            $config->get('ide-helper', []), require $configPath,
        ));
    }
}
