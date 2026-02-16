<?php

namespace Jamel\CrudGen\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class GenerateCrudViewsCommand extends Command
{
    protected $signature = 'crud:generate-views {model? : The model name} {--all : Generate views for all models}';
    
    protected $description = 'Generate CRUD view files for models';

    protected $viewTypes = ['index', 'create', 'edit', 'show'];

    public function handle()
    {
        if ($this->option('all')) {
            return $this->generateForAllModels();
        }

        $modelName = $this->argument('model');

        if (!$modelName) {
            $this->error('Please provide a model name or use --all flag');
            $this->info('Usage: php artisan crud:generate-views User');
            $this->info('   or: php artisan crud:generate-views --all');
            return 1;
        }

        return $this->generateViewsForModel($modelName);
    }

    protected function generateForAllModels()
    {
        $modelsPath = app_path('Models');

        if (!File::exists($modelsPath)) {
            $this->error('Models directory not found!');
            return 1;
        }

        $files = File::files($modelsPath);
        $phpFiles = collect($files)->filter(fn($file) => $file->getExtension() === 'php');

        if ($phpFiles->isEmpty()) {
            $this->warn('No models found!');
            return 0;
        }

        $this->info('Generating views for all models...');
        $this->newLine();

        foreach ($phpFiles as $file) {
            $modelName = pathinfo($file->getFilename(), PATHINFO_FILENAME);
            $this->generateViewsForModel($modelName, false);
        }

        $this->newLine();
        $this->info('✓ All views generated successfully!');

        return 0;
    }

    protected function generateViewsForModel($modelName, $showSuccess = true)
    {
        $folderName = Str::plural(Str::snake($modelName));
        $viewsPath = resource_path('views/' . $folderName);

        // Create folder if it doesn't exist
        if (!File::exists($viewsPath)) {
            File::makeDirectory($viewsPath, 0755, true);
            $this->line("📁 Created folder: views/{$folderName}");
        } else {
            $this->warn("📁 Folder already exists: views/{$folderName}");
        }

        // Generate layout file (only once)
        $this->createLayoutFile();

        // Generate each view file
        foreach ($this->viewTypes as $viewType) {
            $this->createViewFile($viewsPath, $viewType, $modelName, $folderName);
        }

        if ($showSuccess) {
            $this->newLine();
            $this->info("✓ CRUD views generated for {$modelName} model!");
            $this->info("Location: resources/views/{$folderName}/");
        }

        return 0;
    }

    protected function createViewFile($path, $viewType, $modelName, $folderName)
    {
        $fileName = "{$viewType}.blade.php";
        $filePath = $path . '/' . $fileName;

        if (File::exists($filePath)) {
            $this->line("  ⚠ {$fileName} already exists, skipping...");
            return;
        }

        $content = $this->getViewContentFromStub($viewType, $modelName, $folderName);
        File::put($filePath, $content);
        
        $this->line("  ✓ Created: {$fileName}");
    }

    protected function getViewContentFromStub($viewType, $modelName, $folderName)
    {
        $stubPath = __DIR__ . "/../stubs/views/{$viewType}.blade.stub";

        if (!File::exists($stubPath)) {
            return "{{-- {$viewType} view for {$modelName} --}}\n";
        }

        $stub = File::get($stubPath);

        // Prepare replacements
        $modelVariable = Str::camel($modelName);
        $modelVariablePlural = Str::plural($modelVariable);
        $modelTitle = Str::title(Str::replace('_', ' ', Str::snake($modelName)));
        $modelTitlePlural = Str::plural($modelTitle);

        // Replace placeholders
        $replacements = [
            '{{modelName}}' => $modelName,
            '{{modelVariable}}' => $modelVariable,
            '{{modelVariablePlural}}' => $modelVariablePlural,
            '{{modelTitle}}' => $modelTitle,
            '{{modelTitlePlural}}' => $modelTitlePlural,
            '{{folderName}}' => $folderName,
        ];

        $content = str_replace(array_keys($replacements), array_values($replacements), $stub);

        // Get columns for the model
        $columns = $this->getModelColumns($modelName);

        // Generate form fields for create and edit views
        if (in_array($viewType, ['create', 'edit'])) {
            $formFields = $this->generateFormFields($columns, $viewType, $modelVariable);
            $content = str_replace('{{-- Add more fields here --}}', $formFields, $content);
        }

        // Generate table columns for index views
        if ($viewType === 'index') {
            $tableHeaders = $this->generateTableHeaders($columns);
            $tableRows = $this->generateTableRows($columns, $modelVariable);
            $content = str_replace('{{-- Table Headers --}}', $tableHeaders, $content);
            $content = str_replace('{{-- Table Rows --}}', $tableRows, $content);
        }

        // Generate detail rows for show view
        if ($viewType === 'show') {
            $detailRows = $this->generateDetailRows($columns, $modelVariable);
            $content = str_replace('{{-- Detail Rows --}}', $detailRows, $content);
        }

        return $content;
    }

    protected function getModelColumns($modelName)
    {
        $migrationsPath = database_path('migrations');

        if (!File::exists($migrationsPath)) {
            return [];
        }

        $tableName = Str::plural(Str::snake($modelName));
        $migrations = collect(File::files($migrationsPath))
            ->filter(fn($file) => $file->getExtension() === 'php')
            ->sortBy(fn($file) => $file->getFilename());

        foreach ($migrations as $migration) {
            $content = File::get($migration->getPathname());
            
            // Look for table creation with the matching name
            if (preg_match('/Schema::create\([\'"]' . preg_quote($tableName) . '[\'"]/', $content)) {
                return $this->extractColumnsFromMigration($content);
            }
        }

        return [];
    }

    protected function extractColumnsFromMigration($migrationContent)
    {
        $columns = [];

        // Match column definitions: $table->type('name', ...)->modifiers()
        preg_match_all(
            '/\$table->(\w+)\([\'"](\w+)[\'"](?:,\s*([^\)]+))?\)((?:->(?:\w+)\([^\)]*\))*)?/',
            $migrationContent,
            $matches,
            PREG_SET_ORDER
        );

        foreach ($matches as $match) {
            $type = $match[1];
            $name = $match[2];
            $modifiers = $match[4] ?? '';

            // Skip id, timestamps, and soft deletes
            if ($type === 'id' || $type === 'timestamps' || $type === 'softDeletes' || $type === 'rememberToken') {
                continue;
            }

            $columns[] = [
                'name' => $name,
                'type' => $type,
                'nullable' => str_contains($modifiers, 'nullable'),
                'modifiers' => $modifiers,
            ];
        }

        return $columns;
    }

    protected function generateFormFields($columns, $viewType = 'create', $modelVariable = null)
    {
        if (empty($columns)) {
            return '';
        }

        $fields = '';

        foreach ($columns as $column) {
            $fieldName = $column['name'];
            $fieldLabel = Str::title(Str::replace('_', ' ', $fieldName));
            $isRequired = !$column['nullable'];
            $requiredAttr = $isRequired ? ' required' : '';
            $fieldType = $this->getInputType($column['type']);

            // For edit views, use model variable to populate old values
            $oldValue = $viewType === 'edit' 
                ? "{{ old('{$fieldName}', \${$modelVariable}->{$fieldName}) }}"
                : "{{ old('{$fieldName}') }}";

            if ($fieldType === 'textarea') {
                $fields .= "                        <div class=\"mb-3\">\n";
                $fields .= "                            <label for=\"{$fieldName}\" class=\"form-label\">{$fieldLabel}</label>\n";
                $fields .= "                            <textarea class=\"form-control @error('{$fieldName}') is-invalid @enderror\" \n";
                $fields .= "                                      id=\"{$fieldName}\" name=\"{$fieldName}\"{$requiredAttr}>" . $oldValue . "</textarea>\n";
                $fields .= "                            @error('{$fieldName}')\n";
                $fields .= "                                <div class=\"invalid-feedback\">{{ \$message }}</div>\n";
                $fields .= "                            @enderror\n";
                $fields .= "                        </div>\n\n";
            } elseif ($fieldType === 'checkbox') {
                $checkedValue = $viewType === 'edit'
                    ? "{{ \${$modelVariable}->{$fieldName} ? 'checked' : '' }}"
                    : "{{ old('{$fieldName}') ? 'checked' : '' }}";
                $fields .= "                        <div class=\"mb-3 form-check\">\n";
                $fields .= "                            <input type=\"checkbox\" class=\"form-check-input @error('{$fieldName}') is-invalid @enderror\" \n";
                $fields .= "                                   id=\"{$fieldName}\" name=\"{$fieldName}\" value=\"1\" {$checkedValue}>\n";
                $fields .= "                            <label class=\"form-check-label\" for=\"{$fieldName}\">{$fieldLabel}</label>\n";
                $fields .= "                            @error('{$fieldName}')\n";
                $fields .= "                                <div class=\"invalid-feedback\">{{ \$message }}</div>\n";
                $fields .= "                            @enderror\n";
                $fields .= "                        </div>\n\n";
            } else {
                $fields .= "                        <div class=\"mb-3\">\n";
                $fields .= "                            <label for=\"{$fieldName}\" class=\"form-label\">{$fieldLabel}</label>\n";
                $fields .= "                            <input type=\"{$fieldType}\" class=\"form-control @error('{$fieldName}') is-invalid @enderror\" \n";
                $fields .= "                                   id=\"{$fieldName}\" name=\"{$fieldName}\" value=\"{$oldValue}\"{$requiredAttr}>\n";
                $fields .= "                            @error('{$fieldName}')\n";
                $fields .= "                                <div class=\"invalid-feedback\">{{ \$message }}</div>\n";
                $fields .= "                            @enderror\n";
                $fields .= "                        </div>\n\n";
            }
        }

        return rtrim($fields);
    }

    protected function getInputType($columnType)
    {
        $typeMap = [
            'string' => 'text',
            'text' => 'textarea',
            'integer' => 'number',
            'bigInteger' => 'number',
            'tinyInteger' => 'number',
            'smallInteger' => 'number',
            'mediumInteger' => 'number',
            'float' => 'number',
            'double' => 'number',
            'decimal' => 'number',
            'boolean' => 'checkbox',
            'date' => 'date',
            'datetime' => 'datetime-local',
            'timestamp' => 'datetime-local',
            'time' => 'time',
            'email' => 'email',
            'json' => 'textarea',
            'foreignId' => 'number',
            'unsignedBigInteger' => 'number',
            'unsignedInteger' => 'number',
        ];

        return $typeMap[$columnType] ?? 'text';
    }

    protected function createLayoutFile()
    {
        $layoutPath = resource_path('views/layouts');
        $layoutFile = $layoutPath . '/app.blade.php';

        // Create layouts folder if it doesn't exist
        if (!File::exists($layoutPath)) {
            File::makeDirectory($layoutPath, 0755, true);
            $this->line("📁 Created folder: views/layouts");
        }

        // Only create layout if it doesn't already exist
        if (File::exists($layoutFile)) {
            $this->line("  ⚠ app.blade.php already exists, skipping...");
            return;
        }

        $stubPath = __DIR__ . "/../stubs/views/layout.blade.stub";

        if (!File::exists($stubPath)) {
            $this->warn("Layout stub not found!");
            return;
        }

        $stub = File::get($stubPath);
        File::put($layoutFile, $stub);
        
        $this->line("  ✓ Created: layouts/app.blade.php");
    }

    protected function generateTableHeaders($columns)
    {
        if (empty($columns)) {
            return "                                    <th>Name</th>\n";
        }

        $headers = '';
        foreach ($columns as $column) {
            $fieldLabel = Str::title(Str::replace('_', ' ', $column['name']));
            $headers .= "                                    <th>{$fieldLabel}</th>\n";
        }

        return rtrim($headers);
    }

    protected function generateTableRows($columns, $modelVariable)
    {
        if (empty($columns)) {
            return "                                        <td>{{ \${$modelVariable}->name }}</td>\n";
        }

        $rows = '';
        foreach ($columns as $column) {
            $fieldName = $column['name'];
            // Handle different field types for display
            if (in_array($column['type'], ['text', 'longText', 'mediumText'])) {
                // For text fields, show truncated version
                $rows .= "                                        <td>{{ Str::limit(\${$modelVariable}->{$fieldName}, 50) }}</td>\n";
            } elseif (in_array($column['type'], ['boolean'])) {
                // For boolean fields, show badge
                $rows .= "                                        <td>\n";
                $rows .= "                                            @if(\${$modelVariable}->{$fieldName})\n";
                $rows .= "                                                <span class=\"badge bg-success\">Yes</span>\n";
                $rows .= "                                            @else\n";
                $rows .= "                                                <span class=\"badge bg-danger\">No</span>\n";
                $rows .= "                                            @endif\n";
                $rows .= "                                        </td>\n";
            } elseif (in_array($column['type'], ['date', 'datetime', 'timestamp'])) {
                // For date fields, format them
                $rows .= "                                        <td>{{ \${$modelVariable}->{$fieldName}?->format('Y-m-d H:i') }}</td>\n";
            } else {
                // Default: show the field value
                $rows .= "                                        <td>{{ \${$modelVariable}->{$fieldName} }}</td>\n";
            }
        }

        return rtrim($rows);
    }

    protected function generateDetailRows($columns, $modelVariable)
    {
        if (empty($columns)) {
            return "                        <tr>\n                            <th>Name</th>\n                            <td>{{ \${$modelVariable}->name }}</td>\n                        </tr>\n";
        }

        $rows = '';
        foreach ($columns as $column) {
            $fieldName = $column['name'];
            $fieldLabel = Str::title(Str::replace('_', ' ', $fieldName));
            
            $rows .= "                        <tr>\n";
            $rows .= "                            <th>{$fieldLabel}</th>\n";
            
            // Handle different field types for display
            if (in_array($column['type'], ['text', 'longText', 'mediumText'])) {
                // For text fields, show full content
                $rows .= "                            <td>{{ \${$modelVariable}->{$fieldName} }}</td>\n";
            } elseif (in_array($column['type'], ['boolean'])) {
                // For boolean fields, show badge
                $rows .= "                            <td>\n";
                $rows .= "                                @if(\${$modelVariable}->{$fieldName})\n";
                $rows .= "                                    <span class=\"badge bg-success\">Yes</span>\n";
                $rows .= "                                @else\n";
                $rows .= "                                    <span class=\"badge bg-danger\">No</span>\n";
                $rows .= "                                @endif\n";
                $rows .= "                            </td>\n";
            } elseif (in_array($column['type'], ['date', 'datetime', 'timestamp'])) {
                // For date fields, format them
                $rows .= "                            <td>{{ \${$modelVariable}->{$fieldName}?->format('Y-m-d H:i:s') }}</td>\n";
            } else {
                // Default: show the field value
                $rows .= "                            <td>{{ \${$modelVariable}->{$fieldName} }}</td>\n";
            }
            
            $rows .= "                        </tr>\n";
        }

        return rtrim($rows);
    }
}
