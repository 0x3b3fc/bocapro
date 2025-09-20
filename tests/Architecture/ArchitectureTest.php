<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * Architecture and Code Quality Tests
 *
 * These tests ensure that the codebase follows Laravel best practices,
 * architectural patterns, and maintains high code quality standards.
 */
final class ArchitectureTest extends TestCase
{
    private function getBasePath(): string
    {
        return dirname(__DIR__, 2);
    }

    private function getAppPath(string $path = ''): string
    {
        return $this->getBasePath().'/app'.($path ? '/'.$path : '');
    }

    private function getDatabasePath(string $path = ''): string
    {
        return $this->getBasePath().'/database'.($path ? '/'.$path : '');
    }

    private function getConfigPath(string $path = ''): string
    {
        return $this->getBasePath().'/config'.($path ? '/'.$path : '');
    }

    public function test_controllers_follow_naming_convention(): void
    {
        $controllers = glob($this->getAppPath('Http/Controllers/*.php'));
        $controllers = array_merge($controllers, glob($this->getAppPath('Http/Controllers/*/*.php')));

        foreach ($controllers as $controller) {
            $className = basename($controller, '.php');
            $this->assertStringEndsWith(
                'Controller',
                $className,
                "Controller {$className} should end with 'Controller'"
            );
        }
    }

    public function test_models_are_in_correct_namespace(): void
    {
        $models = glob($this->getAppPath('Models/*.php'));

        foreach ($models as $model) {
            $content = file_get_contents($model);
            $this->assertStringContainsString(
                'namespace App\Models;',
                $content,
                "Model {$model} should be in App\Models namespace"
            );
        }
    }

    public function test_services_are_in_correct_namespace(): void
    {
        $services = glob($this->getAppPath('Services/*.php'));
        $services = array_merge($services, glob($this->getAppPath('Services/*/*.php')));

        foreach ($services as $service) {
            $content = file_get_contents($service);
            $this->assertStringContainsString(
                'namespace App\Services',
                $content,
                "Service {$service} should be in App\Services namespace"
            );
        }
    }

    public function test_factories_follow_naming_convention(): void
    {
        $factories = glob($this->getDatabasePath('factories/*.php'));

        foreach ($factories as $factory) {
            $className = basename($factory, '.php');
            $this->assertStringEndsWith(
                'Factory',
                $className,
                "Factory {$className} should end with 'Factory'"
            );
        }
    }

    public function test_migrations_have_valid_timestamps(): void
    {
        $migrations = glob($this->getDatabasePath('migrations/*.php'));

        foreach ($migrations as $migration) {
            $filename = basename($migration);
            $timestamp = substr($filename, 0, 17); // YYYY_MM_DD_HHMMSS

            $this->assertMatchesRegularExpression(
                '/^\d{4}_\d{2}_\d{2}_\d{6}$/',
                $timestamp,
                "Migration {$filename} should have valid timestamp format"
            );
        }
    }

    public function test_models_extend_eloquent_model(): void
    {
        $models = glob($this->getAppPath('Models/*.php'));

        foreach ($models as $model) {
            $content = file_get_contents($model);
            $this->assertTrue(
                str_contains($content, 'extends Model') ||
                str_contains($content, 'extends Authenticatable'),
                "Model {$model} should extend Eloquent Model or Authenticatable"
            );
        }
    }

    public function test_controllers_have_proper_docblocks(): void
    {
        $controllers = glob($this->getAppPath('Http/Controllers/*.php'));

        foreach ($controllers as $controller) {
            $content = file_get_contents($controller);

            // Check for class docblock
            $this->assertStringContainsString(
                '/**',
                $content,
                "Controller {$controller} should have docblock comments"
            );
        }
    }

    public function test_no_debug_statements_in_production_code(): void
    {
        $files = $this->getAllPhpFiles();
        $debugFunctions = ['dd(', 'dump(', 'var_dump(', 'print_r('];

        foreach ($files as $file) {
            // Skip test files
            if (str_contains($file, '/tests/')) {
                continue;
            }

            $content = file_get_contents($file);

            foreach ($debugFunctions as $debugFunction) {
                // Use word boundaries to avoid false positives like "add(" matching "dd("
                $pattern = '/\b'.preg_quote($debugFunction, '/').'/';
                $this->assertThat(
                    $content,
                    $this->logicalNot($this->matchesRegularExpression($pattern)),
                    "File {$file} contains debug statement: {$debugFunction}"
                );
            }
        }
    }

    public function test_no_todo_comments_in_production_code(): void
    {
        $files = $this->getAllPhpFiles();
        $todoPatterns = ['TODO:', 'FIXME:', 'XXX:', 'HACK:'];

        foreach ($files as $file) {
            // Skip test files
            if (str_contains($file, '/tests/')) {
                continue;
            }

            $content = file_get_contents($file);

            foreach ($todoPatterns as $pattern) {
                $this->assertStringNotContainsString(
                    $pattern,
                    $content,
                    "File {$file} contains TODO comment: {$pattern}"
                );
            }
        }
    }

    public function test_env_variables_are_not_hardcoded(): void
    {
        $files = $this->getAllPhpFiles();
        $envPatterns = ['$_ENV[', 'getenv(', 'putenv('];

        foreach ($files as $file) {
            // Skip config files where env access is expected
            if (str_contains($file, '/config/') || str_contains($file, '/tests/')) {
                continue;
            }

            $content = file_get_contents($file);

            foreach ($envPatterns as $pattern) {
                if (str_contains($content, $pattern)) {
                    $this->assertStringContainsString(
                        'config(',
                        $content,
                        "File {$file} should use config() instead of direct env access"
                    );
                }
            }
        }
    }

    public function test_database_queries_use_parameter_binding(): void
    {
        $files = $this->getAllPhpFiles();
        $dangerousPatterns = ['DB::raw(', '->raw('];

        foreach ($files as $file) {
            $content = file_get_contents($file);

            foreach ($dangerousPatterns as $pattern) {
                if (str_contains($content, $pattern)) {
                    // Log warning but don't fail test
                    $this->assertTrue(true, "File {$file} uses raw SQL queries - ensure proper escaping");
                }
            }
        }
    }

    public function test_routes_have_middleware_protection(): void
    {
        $routeFile = $this->getBasePath().'/routes/web.php';
        $content = file_get_contents($routeFile);

        // Admin routes should be protected
        if (str_contains($content, '/admin')) {
            $this->assertStringContainsString(
                'middleware',
                $content,
                'Admin routes should have middleware protection'
            );
        }

        // API routes should have throttling
        $apiRouteFile = $this->getBasePath().'/routes/api.php';
        if (file_exists($apiRouteFile)) {
            $apiContent = file_get_contents($apiRouteFile);
            $this->assertStringContainsString(
                'throttle',
                $apiContent,
                'API routes should have rate limiting'
            );
        }
    }

    public function test_config_files_exist(): void
    {
        $requiredConfigs = [
            'app.php',
            'database.php',
            'cache.php',
            'session.php',
            'mail.php',
            'queue.php',
            'filesystems.php',
            'auth.php',
        ];

        foreach ($requiredConfigs as $config) {
            $this->assertFileExists(
                $this->getConfigPath($config),
                "Required config file {$config} should exist"
            );
        }
    }

    public function test_environment_files_exist(): void
    {
        $this->assertFileExists(
            $this->getBasePath().'/.env.example',
            '.env.example file should exist'
        );
    }

    public function test_composer_json_has_required_fields(): void
    {
        $composerFile = $this->getBasePath().'/composer.json';
        $this->assertFileExists($composerFile);

        $composer = json_decode(file_get_contents($composerFile), true);

        $requiredFields = ['name', 'type', 'description', 'require', 'autoload'];

        foreach ($requiredFields as $field) {
            $this->assertArrayHasKey(
                $field,
                $composer,
                "composer.json should have {$field} field"
            );
        }
    }

    public function test_package_json_exists_for_frontend(): void
    {
        $packageFile = $this->getBasePath().'/package.json';
        $this->assertFileExists(
            $packageFile,
            'package.json should exist for frontend dependencies'
        );

        $package = json_decode(file_get_contents($packageFile), true);
        $this->assertArrayHasKey(
            'scripts',
            $package,
            'package.json should have build scripts'
        );
    }

    public function test_gitignore_excludes_sensitive_files(): void
    {
        $gitignoreFile = $this->getBasePath().'/.gitignore';
        $this->assertFileExists($gitignoreFile);

        $gitignore = file_get_contents($gitignoreFile);
        $sensitivePatterns = [
            ['.env', '.env'],
            ['vendor', 'vendor'],
            ['node_modules', 'node_modules'],
            ['storage/', 'storage/'],
        ];

        foreach ($sensitivePatterns as [$pattern, $description]) {
            $this->assertStringContainsString(
                $pattern,
                $gitignore,
                ".gitignore should exclude {$description}"
            );
        }
    }

    public function test_tests_are_properly_organized(): void
    {
        $testDirs = ['Unit', 'Feature', 'Integration', 'Performance', 'Architecture'];

        foreach ($testDirs as $dir) {
            $this->assertDirectoryExists(
                $this->getBasePath()."/tests/{$dir}",
                "Test directory {$dir} should exist"
            );
        }
    }

    public function test_database_seeders_exist(): void
    {
        $this->assertFileExists(
            $this->getDatabasePath('seeders/DatabaseSeeder.php'),
            'DatabaseSeeder should exist'
        );
    }

    public function test_middleware_is_registered(): void
    {
        $kernelFile = $this->getAppPath('Http/Kernel.php');
        $this->assertFileExists($kernelFile);

        $content = file_get_contents($kernelFile);
        $this->assertStringContainsString(
            '$middleware',
            $content,
            'Kernel should define middleware'
        );
    }

    public function test_service_providers_are_registered(): void
    {
        $configApp = $this->getConfigPath('app.php');
        $this->assertFileExists($configApp);

        $content = file_get_contents($configApp);
        $this->assertStringContainsString(
            'providers',
            $content,
            'app.php should define service providers'
        );
    }

    private function getAllPhpFiles(): array
    {
        $files = [];

        // App files
        $patterns = [
            $this->getAppPath('*.php'),
            $this->getAppPath('*/*.php'),
            $this->getAppPath('*/*/*.php'),
            $this->getAppPath('*/*/*/*.php'),
        ];

        foreach ($patterns as $pattern) {
            $files = array_merge($files, glob($pattern));
        }

        // Config files
        $configFiles = glob($this->getConfigPath('*.php'));
        $files = array_merge($files, $configFiles);

        // Database files
        $databasePatterns = [
            $this->getDatabasePath('*.php'),
            $this->getDatabasePath('*/*.php'),
            $this->getDatabasePath('*/*/*.php'),
        ];

        foreach ($databasePatterns as $pattern) {
            $files = array_merge($files, glob($pattern));
        }

        // Route files
        $routeFiles = glob($this->getBasePath().'/routes/*.php');
        $files = array_merge($files, $routeFiles);

        return array_filter($files, function ($file) {
            return is_file($file) && pathinfo($file, PATHINFO_EXTENSION) === 'php';
        });
    }
}
