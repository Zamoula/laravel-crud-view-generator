<?php

namespace Jamel\CrudGen;

use Illuminate\Support\ServiceProvider;
use Jamel\CrudGen\Commands\InspectModelsCommand;
use Jamel\CrudGen\Commands\ListModelsCommand;
use Jamel\CrudGen\Commands\GenerateCrudViewsCommand;

class CrudServiceProvider extends ServiceProvider
{
    public function register()
    {
        // Merge config
        $this->mergeConfigFrom(
            __DIR__.'/../config/crud-gen.php', 'crud-gen'
        );
    }

    public function boot()
    {
        // Publish config
        $this->publishes([
            __DIR__.'/../config/crud-gen.php' => $this->app->configPath('crud-gen.php'),
        ], 'config');

        if ($this->app->runningInConsole()) {
            $this->commands([
                ListModelsCommand::class,
                InspectModelsCommand::class,
                GenerateCrudViewsCommand::class,
            ]);
        }
    }
}