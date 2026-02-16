<?php

namespace Jamel\CrudGen\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ListModelsCommand extends Command
{
    protected $signature = 'crud:list-models';

    protected $description = 'List all models in the Models directory';

    public function handle()
    {
        $modelsPath = app_path('Models');

        if (!File::exists($modelsPath)) {
            $this->error('Models directory not found!');
            return 1;
        }

        $files = File::files($modelsPath);

        if (empty($files)) {
            $this->warn('No models found in '. $modelsPath);
            return 0;
        }

        $this->info('Models found:');
        $this->newLine();

        foreach($files as $file) {
            $filename = $file->getFilename();

            // Only show PHP files
            if ($file->getExtension() === 'php') {
                $this->line('  ✓ ' . $filename);
            }
        }
    }
}