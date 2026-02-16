# Crud-Gen - Laravel CRUD View Generator

<p align="center">
  <a href="https://packagist.org/packages/jamel/crud-gen">
    <img src="https://img.shields.io/packagist/v/jamel/crud-gen?label=Latest%20Release&style=flat-square" alt="Latest Release">
  </a>
  <a href="https://github.com/Zamoula/laravel-crud-view-generator/blob/main/LICENSE">
    <img src="https://img.shields.io/packagist/l/jamel/crud-gen?style=flat-square" alt="License">
  </a>
  <a href="https://packagist.org/packages/jamel/crud-gen">
    <img src="https://img.shields.io/packagist/php-v/jamel/crud-gen?style=flat-square" alt="PHP 7.4+">
  </a>
  <a href="https://packagist.org/packages/jamel/crud-gen">
    <img src="https://img.shields.io/badge/Laravel-8.0%2B-orange?style=flat-square" alt="Laravel 8.0+">
  </a>
</p>

A powerful Laravel package that automatically generates CRUD (Create, Read, Update, Delete) view templates for your Eloquent models. This package analyzes your database migrations and models to generate fully-structured Blade view files, saving you time and maintaining consistency across your application.

## Table of Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Commands](#commands)
- [Usage Example](#usage-example)
- [Generated View Structure](#generated-view-structure)
- [Best Practices](#best-practices)
- [Troubleshooting](#troubleshooting)
- [Contributing](#contributing)
- [License](#license)
- [Support](#support)

## Features

- 🚀 **Automatic View Generation** - Generate Blade views for your models in seconds
- 🔍 **Smart Migration Parsing** - Automatically extracts columns from database migrations
- 📝 **Complete CRUD Templates** - Generates index, create, edit, and show views
- 🎨 **Organized Structure** - Creates properly organized view folders for each model
- 🔄 **Batch Generation** - Generate views for all models at once or individually
- 📋 **Model Inspection** - Inspect your models and database schema
- ⚙️ **Configurable** - Publish and customize configuration as needed
- 🔗 **Easy Integration** - Works seamlessly with Laravel 8+

## Requirements

- PHP 7.4 or higher (7.4, 8.0, 8.1, 8.2, 8.3)
- Laravel 8.0 or higher (8, 9, 10, 11)
- Illuminate Support library

## Installation

You can install the package via Composer:

```bash
composer require jamel/crud-gen
```

> **PHP 7.4+** and **Laravel 8.0+** are required.

The package will be auto-discovered by Laravel's service provider discovery. If you're using an older version of Laravel or need to manually register it, add the service provider to your `config/app.php`:

```php
'providers' => [
    // ...
    Jamel\CrudGen\CrudServiceProvider::class,
],
```

## Quick Start

Generate CRUD views for a model in seconds:

```bash
# For a specific model
php artisan crud:generate-views Post

# For all models
php artisan crud:generate-views --all
```

That's it! Your views are ready in `resources/views/posts/` (for the Post model).

### Publish Configuration (Optional)

Customize the package behavior by publishing the config file:

```bash
php artisan vendor:publish --provider="Jamel\CrudGen\CrudServiceProvider" --tag="config"
```

This creates `config/crud-gen.php` in your application.

## Configuration

The package configuration file includes the following options:

```php
return [
    // Enable or disable the package
    'enabled' => true,
    'option' => null,
];
```

## Commands

### 1. Generate CRUD Views

Generate Blade view files for a specific model or all models.

#### Generate views for a specific model:

```bash
php artisan crud:generate-views Post
```

This will create:
- `resources/views/posts/index.blade.php`
- `resources/views/posts/create.blade.php`
- `resources/views/posts/edit.blade.php`
- `resources/views/posts/show.blade.php`
- `resources/views/layouts/app.blade.php` (if not exists)

#### Generate views for all models:

```bash
php artisan crud:generate-views --all
```

This command will automatically generate views for every model in your `app/Models` directory.

#### Command Options

| Option | Description |
|--------|-------------|
| `{model?}` | The model name (optional if using --all) |
| `--all` | Generate views for all models in the Models directory |

#### Output Example

```
📁 Created folder: views/posts
✓ Created: index.blade.php
✓ Created: create.blade.php
✓ Created: edit.blade.php
✓ Created: show.blade.php
✓ CRUD views generated for Post model!
Location: resources/views/posts/
```

### 2. List Models

Display all models in your application's `app/Models` directory.

```bash
php artisan crud:list-models
```

#### Output Example

```
Models found:

  ✓ Post.php
  ✓ User.php
  ✓ Product.php
  ✓ Category.php
```

### 3. Inspect Models

Analyze your database migrations and display the model attributes with their data types.

```bash
php artisan crud:inspect-models
```

Shows all tables and columns from your migrations.

#### Inspect a specific table:

```bash
php artisan crud:inspect-models --table=posts
```

Shows only the columns for the specified table.

## Generated View Structure

The package generates the following view files for each model:

### Index View (`index.blade.php`)
- Displays a paginated list of all records
- Shows table with columns extracted from the migration
- Includes links to create, view, edit, and delete records
- Responsive table design

### Create View (`create.blade.php`)
- Form for creating a new record
- Auto-generated form fields based on database columns
- Validation error handling
- Submit and back buttons

### Edit View (`edit.blade.php`)
- Form for editing an existing record
- Pre-populated with current model data
- Auto-generated form fields based on database columns
- Validation error handling
- Submit and back buttons

### Show View (`show.blade.php`)
- Display detailed information for a single record
- Shows all model attributes
- Includes edit and delete action buttons
- Back to list navigation

### Layout View (`layout.blade.php`)
- Base Blade template used by all generated views
- Navbar and common elements
- Tailwind CSS styling
- Responsive design

## How It Works

1. **Model Detection**: Scans your `app/Models` directory to find available models
2. **Migration Analysis**: Parses database migrations to extract table names and columns
3. **View Generation**: Creates Blade templates with:
   - Appropriate form fields based on column types
   - Table headers and rows for index views
   - Detail displays for show views
   - Proper naming conventions and structure
4. **Smart Placeholders**: Uses replaceable placeholders for:
   - Model names and variables
   - Column lists and form fields
   - Table headers and rows

### Replacement Patterns

The generator uses the following pattern replacements in view stubs:

| Pattern | Replaced With |
|---------|---------------|
| `{{modelName}}` | Model class name (e.g., Post) |
| `{{modelVariable}}` | Camel case model name (e.g., post) |
| `{{modelVariablePlural}}` | Plural camel case (e.g., posts) |
| `{{modelTitle}}` | Title case model name (e.g., Post) |
| `{{modelTitlePlural}}` | Plural title case (e.g., Posts) |
| `{{folderName}}` | Snake case plural folder name (e.g., posts) |

## Usage Example

### Step 1: Create a Model and Migration

```bash
php artisan make:model Post -m
```

In your migration file:

```php
Schema::create('posts', function (Blueprint $table) {
    $table->id();
    $table->string('title');
    $table->text('content');
    $table->string('slug')->unique();
    $table->timestamps();
});
```

### Step 2: Run Migrations

```bash
php artisan migrate
```

### Step 3: Generate CRUD Views

```bash
php artisan crud:generate-views Post
```

### Step 4: Verify Generated Files

Check your `resources/views/posts/` directory for the generated files:

```
resources/views/
├── layouts/
│   └── app.blade.php
└── posts/
    ├── index.blade.php
    ├── create.blade.php
    ├── edit.blade.php
    └── show.blade.php
```

### Step 5: Create Routes (Manual)

While the package generates views, you'll need to create your own routes and controllers:

```php
Route::resource('posts', PostController::class);
```

## File Locations

| Component | Location |
|-----------|----------|
| Service Provider | `src/CrudServiceProvider.php` |
| Commands | `src/Commands/` |
| View Stubs | `src/stubs/views/` |
| Config | `config/crud-gen.php` |

## Naming Conventions

The package follows Laravel naming conventions:

- **Model names**: PascalCase (e.g., Post, ProductCategory)
- **View folders**: snake_case plural (e.g., posts, product_categories)
- **Variables**: camelCase for singular, camelCase plural for collections
- **Class properties**: snake_case in database, camelCase in code

## Supported Column Types

The package recognizes the following migration column types and generates appropriate form inputs:

- `string` → text input
- `text` → textarea
- `integer`, `bigInteger` → number input
- `decimal`, `float` → number input with step
- `boolean` → checkbox
- `date` → date input
- `dateTime`, `timestamp` → datetime input
- `email` → email input
- `url` → url input
- Custom types → text input (default)

## Generated File Examples

### Index View Structure

```php
<div class="container mx-auto mt-8 px-4">
    <table class="min-w-full border-collapse border">
        <thead>
            <tr>
                <!-- Table headers generated from migration -->
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
            <tr>
                <!-- Table rows generated from migration -->
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
```

### Form View Structure

```php
<form action="{{ route('items.store') }}" method="POST">
    @csrf
    <!-- Form fields generated from migration -->
    <button type="submit">Save</button>
</form>
```

## Best Practices

1. **Create Migrations First**: Always define your database schema in migrations before generating views
2. **Use Consistent Naming**: Follow Laravel naming conventions for models and tables
3. **Review Generated Files**: Always review generated views to ensure they match your needs
4. **Customize as Needed**: The generated views are starting points - customize them for your specific requirements
5. **Version Control**: Commit generated views to version control so your team has the same structure
6. **Test Thoroughly**: Test all generated views in your application to ensure they work with your controllers and routes

## Troubleshooting

### Models directory not found
Ensure your Laravel application has an `app/Models` directory with at least one Eloquent model.

**Solution**: Create a model with `php artisan make:model YourModel`

### No migrations found
The `crud:inspect-models` command requires migrations. Create a migration first with `php artisan make:migration`.

**Solution**: Run `php artisan make:migration create_your_table_name` and migrate with `php artisan migrate`

### Folder already exists
If the view folder already exists, the command will skip creating it and display a warning. Existing view files will not be overwritten.

**Solution**: Manually delete the folder if you want to regenerate all views, or move specific files you want to update.

### Columns not extracted properly
Verify your migration file uses the correct syntax for column definitions and follows Laravel migration conventions.

**Solution**: Check that your migration uses `Schema::create()` and proper column definitions like `$table->string('name')`

## Contributing

We welcome contributions! Please feel free to submit a Pull Request. For major changes, please open an issue first to discuss what you would like to change.

### Development Setup

1. Fork the repository
2. Clone your fork: `git clone https://github.com/yourusername/laravel-crud-view-generator.git`
3. Create a feature branch: `git checkout -b feature/amazing-feature`
4. Make your changes and commit: `git commit -m 'Add amazing feature'`
5. Push to your branch: `git push origin feature/amazing-feature`
6. Open a Pull Request

### Testing

Ensure your code follows PSR-4 standards and Laravel conventions.

## License

This package is open-sourced software licensed under the [MIT license](LICENSE).

## Author

- **Zamoula** - [jamelmrad000@gmail.com](mailto:jamelmrad000@gmail.com)  
- GitHub: [Zamoula](https://github.com/Zamoula)

## Support & Feedback

<div align="center">

[⭐ If you find this package helpful, please give it a star!](https://github.com/Zamoula/laravel-crud-view-generator)

</div>

### Getting Help

- 🐛 **Bug Reports**: [Open an issue](https://github.com/Zamoula/laravel-crud-view-generator/issues) with a detailed description
- ✨ **Feature Requests**: [Create a discussion](https://github.com/Zamoula/laravel-crud-view-generator/discussions) with your ideas
- 📖 **Documentation**: See the [full documentation](#) for detailed guides
- 💬 **Discussions**: Join our [community discussions](https://github.com/Zamoula/laravel-crud-view-generator/discussions)

### Related Resources

- [Laravel Documentation](https://laravel.com/docs)
- [Laravel Blade Documentation](https://laravel.com/docs/blade)
- [Laravel Migrations](https://laravel.com/docs/migrations)
- [Laravel Artisan Console](https://laravel.com/docs/artisan)
- [Laravel Models & Relationships](https://laravel.com/docs/eloquent)

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for a detailed list of changes in each release.

### Version 1.0.0 (Current)
- ✨ Initial release
- 🎯 Support for Laravel 8, 9, 10, and 11
- 📋 Three Artisan commands: `crud:generate-views`, `crud:list-models`, `crud:inspect-models`
- 🤖 Automatic view generation from migrations
- ⚙️ Configuration support
- 🎨 Responsive Blade templates with Tailwind CSS

## Security Vulnerabilities

If you discover a security vulnerability, please email [jamelmrad000@gmail.com](mailto:jamelmrad000@gmail.com) instead of using the issue tracker.

## Credits

- Built with ❤️ for the Laravel community
- Inspired by Laravel's built-in scaffolding tools
- Uses Laravel's conventions and best practices

---

<div align="center">

**Made with ❤️ by [Zamoula](https://github.com/Zamoula)**

[⬆ Back to top](#crud-gen---laravel-crud-view-generator)

</div>
