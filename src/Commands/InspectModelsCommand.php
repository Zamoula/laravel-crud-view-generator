<?php

namespace Jamel\CrudGen\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class InspectModelsCommand extends Command
{
    protected $signature = 'crud:inspect-models {--table= : Specific table name to inspect}';
    
    protected $description = 'Inspect migrations and show model attributes';

    protected $columnTypes = [];

    public function handle()
    {
        $migrationsPath = database_path('migrations');

        if (!File::exists($migrationsPath)) {
            $this->error('Migrations directory not found!');
            return 1;
        }

        $migrations = collect(File::files($migrationsPath))
            ->filter(fn($file) => $file->getExtension() === 'php')
            ->sortBy(fn($file) => $file->getFilename());

        if ($migrations->isEmpty()) {
            $this->warn('No migrations found!');
            return 0;
        }

        $tables = $this->parseMigrations($migrations);

        if (empty($tables)) {
            $this->warn('No tables found in migrations!');
            return 0;
        }

        $specificTable = $this->option('table');

        if ($specificTable) {
            if (!isset($tables[$specificTable])) {
                $this->error("Table '{$specificTable}' not found in migrations!");
                return 1;
            }
            $this->displayTable($specificTable, $tables[$specificTable]);
        } else {
            $this->displayAllTables($tables);
        }

        return 0;
    }

    protected function parseMigrations($migrations)
    {
        $tables = [];

        foreach ($migrations as $migration) {
            $content = File::get($migration->getPathname());
            
            // Find table creation/modification
            preg_match_all('/Schema::create\([\'"](\w+)[\'"]/', $content, $createMatches);
            preg_match_all('/Schema::table\([\'"](\w+)[\'"]/', $content, $tableMatches);
            
            $tableNames = array_merge($createMatches[1] ?? [], $tableMatches[1] ?? []);

            foreach ($tableNames as $tableName) {
                if (!isset($tables[$tableName])) {
                    $tables[$tableName] = [
                        'columns' => [],
                        'model' => $this->getModelName($tableName),
                    ];
                }

                $columns = $this->extractColumns($content);
                $tables[$tableName]['columns'] = array_merge(
                    $tables[$tableName]['columns'],
                    $columns
                );
            }
        }

        return $tables;
    }

    protected function extractColumns($content)
    {
        $columns = [];

        // Match column definitions
        $patterns = [
            // $table->string('name')
            '/\$table->(\w+)\([\'"](\w+)[\'"](?:,\s*(\d+))?\)/',
            // $table->integer('age')->nullable()
            '/\$table->(\w+)\([\'"](\w+)[\'"](?:,\s*(\d+))?\)(?:->(\w+)\(\))*/',
        ];

        // Common column methods
        preg_match_all('/\$table->(\w+)\([\'"](\w+)[\'"](?:,\s*([^\)]+))?\)((?:->(?:nullable|default|unsigned|unique|index)\([^\)]*\))*)?/', $content, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $type = $match[1];
            $name = $match[2];
            $length = $match[3] ?? null;
            $modifiers = $match[4] ?? '';

            // Skip timestamps and id
            if (in_array($type, ['timestamps', 'softDeletes', 'rememberToken'])) {
                if ($type === 'timestamps') {
                    $columns[] = [
                        'name' => 'created_at',
                        'type' => 'timestamp',
                        'nullable' => true,
                        'default' => null,
                    ];
                    $columns[] = [
                        'name' => 'updated_at',
                        'type' => 'timestamp',
                        'nullable' => true,
                        'default' => null,
                    ];
                }
                continue;
            }

            $columns[] = [
                'name' => $name,
                'type' => $this->normalizeType($type, $length),
                'nullable' => str_contains($modifiers, 'nullable'),
                'default' => $this->extractDefault($modifiers),
                'unique' => str_contains($modifiers, 'unique'),
            ];
        }

        return $columns;
    }

    protected function normalizeType($type, $length = null)
    {
        $typeMap = [
            'string' => 'varchar' . ($length ? "($length)" : '(255)'),
            'text' => 'text',
            'integer' => 'int',
            'bigInteger' => 'bigint',
            'tinyInteger' => 'tinyint',
            'smallInteger' => 'smallint',
            'mediumInteger' => 'mediumint',
            'unsignedBigInteger' => 'bigint unsigned',
            'unsignedInteger' => 'int unsigned',
            'float' => 'float',
            'double' => 'double',
            'decimal' => 'decimal',
            'boolean' => 'boolean',
            'date' => 'date',
            'datetime' => 'datetime',
            'timestamp' => 'timestamp',
            'time' => 'time',
            'json' => 'json',
            'foreignId' => 'bigint unsigned',
        ];

        return $typeMap[$type] ?? $type;
    }

    protected function extractDefault($modifiers)
    {
        if (preg_match('/->default\(([^\)]+)\)/', $modifiers, $matches)) {
            return trim($matches[1], '\'"');
        }
        return null;
    }

    protected function getModelName($tableName)
    {
        return Str::studly(Str::singular($tableName));
    }

    protected function displayAllTables($tables)
    {
        $this->info('Models and their attributes:');
        $this->newLine();

        foreach ($tables as $tableName => $data) {
            $this->displayTable($tableName, $data);
            $this->newLine();
        }

        $this->info('Total tables: ' . count($tables));
    }

    protected function displayTable($tableName, $data)
    {
        $this->line("📦 <fg=cyan>Table:</> <fg=yellow>{$tableName}</>");
        $this->line("📝 <fg=cyan>Model:</> <fg=green>{$data['model']}</>");
        $this->newLine();

        if (empty($data['columns'])) {
            $this->line('  No columns found');
            return;
        }

        $headers = ['Column', 'Type', 'Nullable', 'Default', 'Unique'];
        $rows = [];

        foreach ($data['columns'] as $column) {
            $rows[] = [
                $column['name'],
                $column['type'],
                $column['nullable'] ? 'Yes' : 'No',
                $column['default'] ?? '-',
                $column['unique'] ? 'Yes' : 'No',
            ];
        }

        $this->table($headers, $rows);
    }
}