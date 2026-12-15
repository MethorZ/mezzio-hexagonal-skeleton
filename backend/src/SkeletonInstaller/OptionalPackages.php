<?php

declare(strict_types=1);

namespace SkeletonInstaller;

use RuntimeException;
use stdClass;

use function basename;
use function chmod;
use function copy;
use function count;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function in_array;
use function is_array;
use function is_dir;
use function is_string;
use function json_decode;
use function json_encode;
use function mkdir;
use function preg_match;
use function preg_replace;
use function rmdir;
use function scandir;
use function sprintf;
use function str_replace;
use function strlen;
use function strpos;
use function strtolower;
use function substr_replace;
use function trim;
use function unlink;

use const JSON_PRETTY_PRINT;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;
use const PHP_EOL;

/**
 * Skeleton Installer - Interactive package selection during composer create-project
 *
 * This class handles optional package selection and configuration during installation.
 * It removes itself from the project after installation is complete.
 */
class OptionalPackages
{
    public const INSTALL_NONE = 1;

    /**
     * Packages the hexagonal templates use directly, regardless of the selected groups
     */
    private const HEXAGONAL_PACKAGES = [
        'ramsey/uuid' => '^4.9',
    ];

    private const PACKAGE_GROUPS = [
        // === Core Infrastructure ===
        'logging' => [
            'question'       => 'Install Monolog? (application logging - log errors, debug info to files)',
            'packages'       => [
                'monolog/monolog' => '^3.13',
            ],
            'config'         => 'logging.global.php',
            // LoggerInterface factory is registered by logging.global.php
            'configProvider' => null,
            'middleware'     => null,
        ],
        'validation' => [
            'question'       => 'Install Symfony Validator? (validate request data with #[Assert\\*] attributes)',
            'packages'       => [
                'symfony/validator' => '^7.4.23 || ^8.1.11',
            ],
            'config'         => 'validation.global.php',
            'configProvider' => null, // Library - configured via config file
            'middleware'     => null,
        ],
        'caching' => [
            'question'       => 'Install Symfony Cache? (application-level caching - Redis, APCu, filesystem)',
            'packages'       => [
                'symfony/cache' => '^7.4.23 || ^8.1.11',
            ],
            'config'         => 'caching.global.php',
            'configProvider' => null, // Library - configured via config file
            'middleware'     => null,
        ],
        'console' => [
            'question'       => 'Install Symfony Console? (build CLI commands for your application)',
            'packages'       => [
                'symfony/console' => '^7.4.23 || ^8.1.11',
            ],
            'config'         => null,
            'configProvider' => null, // Library - no auto-configuration needed
            'middleware'     => null,
        ],
        // === MethorZ Middleware Packages ===
        'methorz-dto' => [
            'question'       => 'Install methorz/http-dto? (auto-map JSON requests to typed PHP objects, zero-config)',
            'packages'       => [
                'methorz/http-dto' => '^4.1',
            ],
            'config'         => null,
            'configProvider' => '\\MethorZ\\Dto\\Integration\\Mezzio\\ConfigProvider::class',
            'middleware'     => null, // No global middleware, uses DtoHandlerWrapper per route
            'middlewarePos'  => null,
        ],
        'methorz-problem-details' => [
            'question'       => 'Install methorz/http-problem-details? (error handler middleware - RFC 7807 JSON responses)',
            'packages'       => [
                'methorz/http-problem-details' => '^1.3',
            ],
            'config'         => null,
            'configProvider' => '\\MethorZ\\ProblemDetails\\Integration\\Mezzio\\ConfigProvider::class',
            'middleware'     => '\\MethorZ\\ProblemDetails\\Middleware\\ErrorHandlerMiddleware::class',
            'middlewarePos'  => 'first', // should be first to catch all errors
        ],
        'methorz-request-logger' => [
            'question'       => 'Install methorz/http-request-logger? (middleware to log all HTTP requests/responses)',
            'packages'       => [
                'methorz/http-request-logger' => '^1.4',
            ],
            'config'         => null,
            'configProvider' => '\\MethorZ\\RequestLogger\\Integration\\Mezzio\\ConfigProvider::class',
            'middleware'     => '\\MethorZ\\RequestLogger\\Middleware\\LoggingMiddleware::class',
            'middlewarePos'  => 'early', // early to log all requests
        ],
        'methorz-cache' => [
            'question'       => 'Install methorz/http-cache-middleware? (HTTP caching with ETag/304 responses)',
            'packages'       => [
                'methorz/http-cache-middleware' => '^2.0',
            ],
            'config'         => null,
            'configProvider' => '\\MethorZ\\HttpCache\\Integration\\Mezzio\\ConfigProvider::class',
            'middleware'     => '\\MethorZ\\HttpCache\\Middleware\\CacheMiddleware::class',
            'middlewarePos'  => 'after-routing',
        ],
        'methorz-openapi' => [
            'question'       => 'Install methorz/openapi-generator? (auto-generate OpenAPI/Swagger docs from code)',
            'packages'       => [
                'methorz/openapi-generator' => '^2.0',
            ],
            'config'         => 'openapi.yaml',
            'configProvider' => null, // CLI tool only, no ConfigProvider
            'middleware'     => null, // No middleware, just generates docs
        ],
        // === API Middleware ===
        'cors' => [
            'question'       => 'Install Mezzio CORS? (enable Cross-Origin Resource Sharing for API endpoints)',
            'packages'       => [
                'mezzio/mezzio-cors' => '^1.16',
            ],
            'config'         => 'cors.global.php',
            'configProvider' => '\\Mezzio\\Cors\\ConfigProvider::class',
            'middleware'     => null, // Already conditionally loaded in pipeline.php
        ],
        'jwt-auth' => [
            'question'       => 'Install methorz/jwt-auth-middleware? (JWT auth with HS256/RS256, zero-config)',
            'packages'       => [
                'methorz/jwt-auth-middleware' => '^1.4',
            ],
            'config'         => 'jwt-auth.global.php',
            'configProvider' => '\\MethorZ\\JwtAuthMiddleware\\ConfigProvider::class',
            // Middleware works without config (passthrough mode) - only validates routes with auth.required = true.
            // It needs the RouteResult and must run after the implicit HEAD/OPTIONS middleware: placed
            // earlier, HEAD on a protected GET route would skip the token check.
            'middleware'     => '\\MethorZ\\JwtAuthMiddleware\\Middleware\\JwtAuthenticationMiddleware::class',
            'middlewarePos'  => 'before-dispatch',
        ],
        // === Database Layer ===
        'swift-db' => [
            'question'       => 'Install methorz/swift-db? (high-performance MySQL layer with Laravel-style query builder)',
            'packages'       => [
                'methorz/swift-db' => '^3.0',
            ],
            'config'         => 'database.local.php.dist',
            'configProvider' => '\\MethorZ\\SwiftDb\\ConfigProvider::class',
            'middleware'     => null,
        ],
        'migrations' => [
            'question'       => 'Install Doctrine Migrations? (database schema versioning and migration management)',
            'packages'       => [
                'doctrine/migrations' => '^3.9',
            ],
            'config'         => 'migrations.global.php',
            'configProvider' => null, // Configured via config file, no auto-registration
            'middleware'     => null,
        ],
    ];

    /**
     * The generated project's composer.json (backend/composer.json): the installer changes this
     * definition and writes it once at the end. The root composer.json is removed.
     *
     * @var array<string, mixed>
     */
    private array $composerDefinition;

    /** @var list<string> */
    private array $selectedPackages = [];

    /** @var string Architecture style: 'minimal' or 'hexagonal' */
    private string $architectureStyle = 'minimal';

    public function __construct(
        private readonly InstallerIo $io,
        private readonly string $projectRoot,
    ) {
        $definition = json_decode(
            $this->readFile($this->backendComposerFile()),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        if (! is_array($definition)) {
            throw new RuntimeException('backend/composer.json does not contain a JSON object');
        }

        /** @var array<string, mixed> $definition */
        $this->composerDefinition = $definition;
    }

    /**
     * Run the interactive installation
     */
    public function run(): void
    {
        $this->io->write('<info>');
        $this->io->write('  _   _                    ____  _        _      _              ');
        $this->io->write(' | | | | _____  ____ _   / ___|| | _____| | ___| |_ ___  _ __  ');
        $this->io->write(' | |_| |/ _ \\ \\/ / _` |  \\___ \\| |/ / _ \\ |/ _ \\ __/ _ \\| \'_ \\ ');
        $this->io->write(' |  _  |  __/>  < (_| |   ___) |   <  __/ |  __/ || (_) | | | |');
        $this->io->write(' |_| |_|\\___/_/\\_\\__,_|  |____/|_|\\_\\___|_|\\___|\\__\\___/|_| |_|');
        $this->io->write('</info>');
        $this->io->write('');
        $this->io->write('<comment>Setting up your new project...</comment>');
        $this->io->write('');

        // Prompt for architecture style first
        $this->promptArchitectureStyle();

        $this->io->write('');
        $this->io->write('<comment>Select which optional packages to install:</comment>');
        $this->io->write('');

        // Core Infrastructure packages
        $this->io->write('<info>--- Core Infrastructure ---</info>');
        $corePackages = ['logging', 'validation', 'caching', 'console'];
        foreach ($corePackages as $groupName) {
            $this->promptForPackageGroup($groupName, self::PACKAGE_GROUPS[$groupName]);
        }

        $this->io->write('');
        $this->io->write('<info>--- API Middleware ---</info>');
        $apiPackages = ['cors', 'jwt-auth'];
        foreach ($apiPackages as $groupName) {
            $this->promptForPackageGroup($groupName, self::PACKAGE_GROUPS[$groupName]);
        }

        $this->io->write('');
        $this->io->write('<info>--- MethorZ Packages ---</info>');
        $methorzPackages = [
            'methorz-dto',
            'methorz-problem-details',
            'methorz-request-logger',
            'methorz-cache',
            'methorz-openapi',
        ];
        foreach ($methorzPackages as $groupName) {
            $this->promptForPackageGroup($groupName, self::PACKAGE_GROUPS[$groupName]);
        }

        $this->io->write('');
        $this->io->write('<info>--- Database Layer ---</info>');
        $databasePackages = ['swift-db', 'migrations'];
        foreach ($databasePackages as $groupName) {
            $this->promptForPackageGroup($groupName, self::PACKAGE_GROUPS[$groupName]);
        }

        // Name the project after its directory
        $this->updateProjectName();

        // Apply selected packages to backend/composer.json
        $this->applyPackageSelections();

        // Copy config files for selected packages
        $this->copyConfigFiles();

        // Register ConfigProviders in config.php
        $this->registerConfigProviders();

        // Register middleware in pipeline.php
        $this->registerMiddleware();

        // Create project structure based on architecture choice
        if ($this->architectureStyle === 'hexagonal') {
            $this->createHexagonalStructure();
            // Clear config cache after hexagonal structure is created
            // This ensures the new ConfigProviders can be loaded
            $this->clearConfigCache();
        } else {
            $this->createMinimalStructure();
        }

        // Set up migrations infrastructure if Doctrine Migrations was selected
        $this->setupMigrations();

        // Set up bin/console if Symfony Console was selected
        $this->setupConsole();

        // Set up OpenAPI generator if selected
        $this->setupOpenApi();

        // Remove installer from project
        $this->removeInstaller();

        // Persist every composer.json change made above
        $this->writeComposerDefinition();

        $this->io->write('');
        $this->io->write('<info>✓ Package selection complete!</info>');
        $this->io->write('');
    }

    /**
     * Prompt user for architecture style
     */
    private function promptArchitectureStyle(): void
    {
        $this->io->write('<info>--- Project Architecture ---</info>');
        $this->io->write('');
        $this->io->write('Choose your project architecture:');
        $this->io->write('');
        $this->io->write('  <comment>[1] Minimal</comment> - Simple flat structure, great for small/medium projects');
        $this->io->write('      src/App/Application/{Handler,Config,Request,Response}');
        $this->io->write('');
        $this->io->write('  <comment>[2] Hexagonal</comment> - Ports & Adapters pattern with DDD structure');
        $this->io->write('      src/{Module}/{Application,Domain,Infrastructure}');
        $this->io->write('      Full separation: Entities, ValueObjects, Ports, Adapters');
        $this->io->write('');

        $choice = $this->io->ask(
            '<question>Select architecture [1/2]:</question> ',
            '1',
        );

        if ($choice === '2') {
            $this->architectureStyle = 'hexagonal';
            $this->io->write('  <info>✓</info> Hexagonal architecture selected');
            $this->io->write('');
            $this->io->write('  <comment>Your project will include:</comment>');
            $this->io->write('  <comment>  - HealthCheck module as example bounded context</comment>');
            $this->io->write('  <comment>  - Core/ for shared domain elements and infrastructure</comment>');
            $this->io->write('  <comment>  - Full Ports & Adapters pattern</comment>');
        } else {
            $this->architectureStyle = 'minimal';
            $this->io->write('  <info>✓</info> Minimal architecture selected');
        }
    }

    /**
     * Prompt user for a package group
     *
     * @param array<string, mixed> $config
     */
    private function promptForPackageGroup(string $groupName, array $config): void
    {
        /** @var string $question */
        $question = $config['question'];

        $answer = $this->io->askConfirmation(
            sprintf('<question>%s</question> [<comment>y</comment>/n] ', $question),
            true,
        );

        if ($answer) {
            $this->selectedPackages[] = $groupName;
            $this->io->write(sprintf('  <info>✓</info> %s will be installed', $groupName));
        } else {
            $this->io->write(sprintf('  <comment>○</comment> %s skipped', $groupName));
        }
    }

    /**
     * Apply selected packages to composer.json
     */
    private function applyPackageSelections(): void
    {
        $architecturePackages = $this->architectureStyle === 'hexagonal' ? self::HEXAGONAL_PACKAGES : [];

        if ($this->selectedPackages === [] && $architecturePackages === []) {
            return;
        }

        $this->io->write('');
        $this->io->write('<info>Updating backend/composer.json with selected packages...</info>');

        foreach ($architecturePackages as $package => $version) {
            $this->addPackage($package, $version);
        }

        foreach ($this->selectedPackages as $groupName) {
            foreach (self::PACKAGE_GROUPS[$groupName]['packages'] as $package => $version) {
                $this->addPackage($package, $version);
            }
        }
    }

    /**
     * Add a package constraint to the require section
     */
    private function addPackage(string $package, string $version): void
    {
        $packages = $this->definitionSection('require');
        $packages[$package] = $version;
        $this->composerDefinition['require'] = $packages;

        $this->io->write(sprintf('  Added <info>%s</info>: %s', $package, $version));
    }

    /**
     * Copy config files for selected packages
     */
    private function copyConfigFiles(): void
    {
        $configDir = $this->projectRoot . '/backend/config/autoload';
        $templateDir = __DIR__ . '/Resources/config';

        foreach ($this->selectedPackages as $groupName) {
            $config = self::PACKAGE_GROUPS[$groupName];

            if ($config['config'] === null) {
                continue;
            }

            $sourceFile = $templateDir . '/' . $config['config'];
            $targetFile = $configDir . '/' . $config['config'];

            if (file_exists($sourceFile)) {
                copy($sourceFile, $targetFile);
                $this->io->write(sprintf('  Copied config: <info>%s</info>', $config['config']));
            }
        }
    }

    /**
     * Register ConfigProviders in config.php for selected packages
     */
    private function registerConfigProviders(): void
    {
        $providersToAdd = [];

        foreach ($this->selectedPackages as $groupName) {
            $config = self::PACKAGE_GROUPS[$groupName];
            if (isset($config['configProvider'])) {
                $providersToAdd[] = $config['configProvider'];
            }
        }

        if (empty($providersToAdd)) {
            return;
        }

        $this->io->write('');
        $this->io->write('<info>Registering ConfigProviders...</info>');

        $configFile = $this->projectRoot . '/backend/config/config.php';
        $content = $this->readFile($configFile);

        // Find the insertion point (before Application ConfigProvider)
        $marker = '    // Application';
        $position = strpos($content, $marker);

        if ($position === false) {
            $this->io->write('  <error>Could not find insertion point in config.php</error>');
            return;
        }

        // Build the providers section
        $providersSection = "    // Optional packages\n";
        foreach ($providersToAdd as $provider) {
            $providersSection .= "    $provider,\n";
        }
        $providersSection .= "\n";

        // Insert the providers
        $content = substr_replace($content, $providersSection, $position, 0);
        file_put_contents($configFile, $content);

        $this->io->write(sprintf('  Registered <info>%d</info> ConfigProvider(s)', count($providersToAdd)));
    }

    /**
     * Register middleware in pipeline.php for selected packages
     */
    private function registerMiddleware(): void
    {
        $middlewareToAdd = [
            'first'           => [],
            'early'           => [],
            'after-routing'   => [],
            'before-dispatch' => [],
        ];

        foreach ($this->selectedPackages as $groupName) {
            $config = self::PACKAGE_GROUPS[$groupName];
            if ($config['middleware'] !== null) {
                $position = $config['middlewarePos'];
                $middlewareToAdd[$position][] = [
                    'class'   => $config['middleware'],
                    'comment' => $this->getMiddlewareComment($groupName),
                ];
            }
        }

        $hasMiddleware = false;
        foreach ($middlewareToAdd as $items) {
            if (! empty($items)) {
                $hasMiddleware = true;
                break;
            }
        }

        if (! $hasMiddleware) {
            return;
        }

        $this->io->write('');
        $this->io->write('<info>Registering middleware...</info>');

        $pipelineFile = $this->projectRoot . '/backend/config/pipeline.php';
        $content = $this->readFile($pipelineFile);

        // Add "first" middleware (directly inside the error handler)
        if (! empty($middlewareToAdd['first'])) {
            $marker = "    \$app->pipe(ErrorHandler::class);\n";
            $position = strpos($content, $marker);
            if ($position !== false) {
                $middlewareCode = "\n";
                foreach ($middlewareToAdd['first'] as $mw) {
                    $middlewareCode .= "    // {$mw['comment']}\n";
                    $middlewareCode .= "    \$app->pipe({$mw['class']});\n\n";
                }
                $content = substr_replace($content, $marker . $middlewareCode, $position, strlen($marker));
            }
        }

        // Add "early" middleware (after ServerUrlMiddleware)
        if (! empty($middlewareToAdd['early'])) {
            $marker = "    \$app->pipe(ServerUrlMiddleware::class);\n";
            $position = strpos($content, $marker);
            if ($position !== false) {
                $middlewareCode = "\n";
                foreach ($middlewareToAdd['early'] as $mw) {
                    $middlewareCode .= "    // {$mw['comment']}\n";
                    $middlewareCode .= "    \$app->pipe({$mw['class']});\n";
                }
                $middlewareCode .= "\n";
                $content = substr_replace($content, $marker . $middlewareCode, $position, strlen($marker));
            }
        }

        // Add "after-routing" middleware (after RouteMiddleware)
        if (! empty($middlewareToAdd['after-routing'])) {
            $marker = "    \$app->pipe(RouteMiddleware::class);\n";
            $position = strpos($content, $marker);
            if ($position !== false) {
                $middlewareCode = "\n";
                foreach ($middlewareToAdd['after-routing'] as $mw) {
                    $middlewareCode .= "    // {$mw['comment']}\n";
                    $middlewareCode .= "    \$app->pipe({$mw['class']});\n";
                }
                $middlewareCode .= "\n";
                $content = substr_replace($content, $marker . $middlewareCode, $position, strlen($marker));
            }
        }

        // Add "before-dispatch" middleware (after routing and the implicit HEAD/OPTIONS middleware,
        // immediately before DispatchMiddleware). Authentication belongs here; a missing marker is an
        // error so that it is never silently left out of the pipeline.
        if (! empty($middlewareToAdd['before-dispatch'])) {
            $marker = "    \$app->pipe(DispatchMiddleware::class);\n";
            $position = strpos($content, $marker);
            if ($position === false) {
                throw new RuntimeException(sprintf(
                    'Cannot register middleware: "%s" not found in %s',
                    trim($marker),
                    $pipelineFile,
                ));
            }

            $middlewareCode = '';
            foreach ($middlewareToAdd['before-dispatch'] as $mw) {
                $middlewareCode .= "    // {$mw['comment']}\n";
                $middlewareCode .= "    \$app->pipe({$mw['class']});\n\n";
            }
            $content = substr_replace($content, $middlewareCode . $marker, $position, strlen($marker));
        }

        file_put_contents($pipelineFile, $content);

        $totalMiddleware = count($middlewareToAdd['first'])
            + count($middlewareToAdd['early'])
            + count($middlewareToAdd['after-routing'])
            + count($middlewareToAdd['before-dispatch']);
        $this->io->write(sprintf('  Registered <info>%d</info> middleware', $totalMiddleware));
    }

    /**
     * Get descriptive comment for middleware
     */
    private function getMiddlewareComment(string $groupName): string
    {
        $comments = [
            'methorz-dto'             => 'HTTP DTO - Auto-map requests to typed objects',
            'methorz-problem-details' => 'Problem Details - RFC 7807 error responses',
            'methorz-request-logger'  => 'Request Logger - Log all HTTP requests/responses',
            'methorz-cache'           => 'HTTP Cache - ETag and 304 responses',
            'jwt-auth'                => 'JWT Authentication - Protect routes with JWT tokens',
        ];

        return $comments[$groupName] ?? 'Middleware';
    }

    /**
     * Set up bin/console if Symfony Console was selected
     *
     * Minimal projects also get the example command App\Application\Command\HealthCheckCommand,
     * which bin/console registers.
     */
    private function setupConsole(): void
    {
        if (! in_array('console', $this->selectedPackages, true)) {
            return;
        }

        $this->io->write('');
        $this->io->write('<info>Setting up Symfony Console...</info>');

        $this->installConsoleScript();

        if ($this->architectureStyle !== 'minimal') {
            $this->io->write('  <comment>Register your commands in bin/console, then run: php bin/console list</comment>');

            return;
        }

        $commandDir = $this->projectRoot . '/backend/src/App/Application/Command';
        if (! is_dir($commandDir)) {
            mkdir($commandDir, 0755, true);
        }

        copy(__DIR__ . '/Resources/commands/HealthCheckCommand.php', $commandDir . '/HealthCheckCommand.php');
        $this->io->write('  Created <info>Command/HealthCheckCommand.php</info>');

        $this->io->write('');
        $this->io->write('  <comment>✨ Console example ready!</comment>');
        $this->io->write('  <comment>Run: php bin/console app:health-check</comment>');
    }

    /**
     * Copy bin/console (Symfony Console application), unless the project already has one
     */
    private function installConsoleScript(): void
    {
        $binDir = $this->projectRoot . '/backend/bin';
        if (! is_dir($binDir)) {
            mkdir($binDir, 0755, true);
        }

        $consoleTarget = $binDir . '/console';
        if (file_exists($consoleTarget)) {
            return;
        }

        copy(__DIR__ . '/Resources/bin/console', $consoleTarget);
        chmod($consoleTarget, 0755);
        $this->io->write('  Created <info>bin/console</info>');
    }

    /**
     * Set up migrations infrastructure if Doctrine Migrations was selected
     */
    private function setupMigrations(): void
    {
        if (! in_array('migrations', $this->selectedPackages, true)) {
            return;
        }

        $this->io->write('');
        $this->io->write('<info>Setting up Doctrine Migrations...</info>');

        $migrationsDir = $this->projectRoot . '/backend/migrations';
        $templateDir = __DIR__ . '/Resources/migrations';

        // Create migrations directory
        if (! is_dir($migrationsDir)) {
            mkdir($migrationsDir, 0755, true);
            $this->io->write('  Created <info>migrations/</info> directory');
        }

        // Copy migrations configuration files
        $configSource = $templateDir . '/migrations-cli.php';
        $configTarget = $this->projectRoot . '/backend/migrations.php';
        if (file_exists($configSource)) {
            copy($configSource, $configTarget);
            $this->io->write('  Created <info>migrations.php</info>');
        }

        $dbSource = $templateDir . '/migrations-db.php';
        $dbTarget = $this->projectRoot . '/backend/migrations-db.php';
        if (file_exists($dbSource)) {
            copy($dbSource, $dbTarget);
            $this->io->write('  Created <info>migrations-db.php</info>');
        }

        // Copy example migration
        $exampleSource = $templateDir . '/Version20250101000000.php';
        $exampleTarget = $migrationsDir . '/Version20250101000000.php';
        if (file_exists($exampleSource)) {
            copy($exampleSource, $exampleTarget);
            $this->io->write('  Created <info>migrations/Version20250101000000.php</info> (example)');
        }

        // Copy README for documentation
        $readmeSource = $templateDir . '/README.md';
        $readmeTarget = $migrationsDir . '/README.md';
        if (file_exists($readmeSource)) {
            copy($readmeSource, $readmeTarget);
            $this->io->write('  Created <info>migrations/README.md</info>');
        }

        $this->io->write('');
        $this->io->write('  <comment>✨ Migrations ready!</comment>');
        $this->io->write('  <comment>Common commands:</comment>');
        $this->io->write('  <comment>  vendor/bin/doctrine-migrations status</comment>');
        $this->io->write('  <comment>  vendor/bin/doctrine-migrations migrate</comment>');
        $this->io->write('  <comment>  vendor/bin/doctrine-migrations generate</comment>');
        $this->io->write('');
        $this->io->write('  <comment>See migrations/README.md for full documentation</comment>');
    }

    /**
     * Set up OpenAPI generator if selected
     */
    private function setupOpenApi(): void
    {
        if (! in_array('methorz-openapi', $this->selectedPackages, true)) {
            return;
        }

        $this->io->write('');
        $this->io->write('<info>Setting up OpenAPI Generator...</info>');

        $this->installConsoleScript();

        // Create docs directory
        $docsDir = $this->projectRoot . '/backend/docs';
        if (! is_dir($docsDir)) {
            mkdir($docsDir, 0755, true);
            $this->io->write('  Created <info>docs/</info> directory');
        }

        // Add docs script (pass config file path)
        $scripts = $this->definitionSection('scripts');
        $scripts['docs'] = 'php bin/console openapi:generate config/autoload/openapi.yaml';

        // Add to check script
        $check = $scripts['check'] ?? [];
        if (is_string($check)) {
            $check = [$check];
        }
        if (is_array($check) && ! in_array('@docs', $check, true)) {
            $check[] = '@docs';
        }
        $scripts['check'] = $check;
        $this->composerDefinition['scripts'] = $scripts;

        // Add script description
        $descriptions = $this->definitionSection('scripts-descriptions');
        $descriptions['docs'] = 'Generate OpenAPI documentation (YAML + JSON).';
        $this->composerDefinition['scripts-descriptions'] = $descriptions;

        $this->io->write('  Added <info>composer docs</info> script');
        $this->io->write('  Added OpenAPI generation to <info>composer check</info>');
        $this->io->write('');
        $this->io->write('  <comment>✨ OpenAPI Generator ready!</comment>');
        $this->io->write('  <comment>Generate docs: composer docs</comment>');
        $this->io->write('  <comment>Auto-generated with: composer check</comment>');
    }

    /**
     * Create minimal project structure (current behavior)
     */
    private function createMinimalStructure(): void
    {
        $this->io->write('');
        $this->io->write('<info>Creating minimal architecture structure...</info>');

        $srcDir = $this->projectRoot . '/backend/src/App';
        $templateDir = __DIR__ . '/Resources/minimal';

        // Copy minimal architecture templates
        $this->copyMinimalTemplates($srcDir, $templateDir);

        // Create logs directory
        $this->createLogsDirectory();

        $this->io->write('');
        $this->io->write('  <comment>✨ Minimal structure created!</comment>');
        $this->io->write('  <comment>See README.md for usage guide</comment>');
    }

    /**
     * Copy minimal architecture templates
     */
    private function copyMinimalTemplates(string $srcDir, string $templateDir): void
    {
        // Create directories
        $directories = [
            'Application/Handler',
            'Application/Request',
            'Application/Response',
            'Application/Config',
            'Tests/Application/Handler',
        ];

        foreach ($directories as $dir) {
            $fullPath = $srcDir . '/' . $dir;
            if (!is_dir($fullPath)) {
                mkdir($fullPath, 0755, true);
            }
        }

        // Copy template files
        if (is_dir($templateDir)) {
            $this->copyDirectoryRecursive($templateDir, $srcDir);
            $this->io->write('  Created <info>App/Application/</info> structure');
        }
    }

    /**
     * Create hexagonal architecture structure
     */
    private function createHexagonalStructure(): void
    {
        $this->io->write('');
        $this->io->write('<info>Creating hexagonal architecture structure...</info>');

        $srcDir = $this->projectRoot . '/backend/src';
        $templateDir = __DIR__ . '/Resources/hexagonal';

        // Remove the default App structure
        $appDir = $srcDir . '/App';
        if (is_dir($appDir)) {
            $this->recursiveDelete($appDir);
        }

        // Create Core shared module (shared domain base classes and JSON error handling)
        $this->createHexagonalModule('Core', $templateDir, $srcDir, true);

        // Create HealthCheck example module (simplified)
        $this->createHexagonalModule('HealthCheck', $templateDir, $srcDir, false);

        // Create Article CRUD example module
        $this->createHexagonalModule('Article', $templateDir, $srcDir, false);

        // Create logs directory
        $this->createLogsDirectory();

        // Update backend/composer.json autoloading for hexagonal structure
        $this->updateAutoloadingForHexagonal();

        // Register module ConfigProviders
        $this->registerHexagonalConfigProviders();

        $this->io->write('');
        $this->io->write('  <comment>✨ Hexagonal structure created!</comment>');
        $this->io->write('  <comment>Modules: HealthCheck (minimal), Article (full CRUD example)</comment>');
        $this->io->write('  <comment>See README.md for architecture guide</comment>');
    }

    /**
     * Create a hexagonal module structure
     */
    private function createHexagonalModule(string $moduleName, string $templateDir, string $srcDir, bool $isCore): void
    {
        $moduleDir = $srcDir . '/' . $moduleName;
        $moduleTemplateDir = $templateDir . '/' . $moduleName;

        if (!is_dir($moduleTemplateDir)) {
            return; // Skip if template doesn't exist
        }

        // Copy template files recursively
        $this->copyDirectoryRecursive($moduleTemplateDir, $moduleDir);

        $this->io->write(sprintf('  Created module: <info>%s/</info>', $moduleName));
    }



    /**
     * Update autoloading for hexagonal structure
     *
     * Replaces the default App\ namespace with explicit hexagonal module namespaces
     * (paths relative to backend/, where composer runs):
     * - Core\ → src/Core/
     * - HealthCheck\ → src/HealthCheck/
     * - Article\ → src/Article/
     *
     * Note: When adding new modules, you must add their namespace to composer.json.
     */
    private function updateAutoloadingForHexagonal(): void
    {
        $autoload = $this->definitionSection('autoload');
        $psr4 = is_array($autoload['psr-4'] ?? null) ? $autoload['psr-4'] : [];

        // Remove the default namespace from skeleton
        unset($psr4['App\\']);

        // Add explicit hexagonal module namespaces
        $psr4['Core\\'] = 'src/Core/';
        $psr4['HealthCheck\\'] = 'src/HealthCheck/';
        $psr4['Article\\'] = 'src/Article/';

        $autoload['psr-4'] = $psr4;
        $this->composerDefinition['autoload'] = $autoload;

        // The module test namespaces are covered by the module namespaces above
        $autoloadDev = $this->definitionSection('autoload-dev');
        $devPsr4 = is_array($autoloadDev['psr-4'] ?? null) ? $autoloadDev['psr-4'] : [];
        unset($devPsr4['App\\Tests\\']);
        $autoloadDev['psr-4'] = $devPsr4;
        $this->composerDefinition['autoload-dev'] = $autoloadDev;

        $this->io->write('  Updated <info>backend/composer.json</info> with hexagonal namespaces');
    }


    /**
     * Write the composer definition to backend/composer.json
     */
    private function writeComposerDefinition(): void
    {
        $definition = $this->composerDefinition;

        // Empty PSR-4 maps must stay JSON objects
        foreach (['autoload', 'autoload-dev'] as $section) {
            if (is_array($definition[$section] ?? null) && ($definition[$section]['psr-4'] ?? null) === []) {
                $definition[$section]['psr-4'] = new stdClass();
            }
        }

        $json = json_encode($definition, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        if (file_put_contents($this->backendComposerFile(), $json . PHP_EOL) === false) {
            throw new RuntimeException('Cannot write ' . $this->backendComposerFile());
        }

        $this->io->write('  <info>✓</info> Updated <info>backend/composer.json</info>');
    }

    /**
     * A top-level section of the composer definition, empty when it is missing
     *
     * @return array<mixed>
     */
    private function definitionSection(string $key): array
    {
        $section = $this->composerDefinition[$key] ?? [];

        return is_array($section) ? $section : [];
    }

    private function backendComposerFile(): string
    {
        return $this->projectRoot . '/backend/composer.json';
    }

    private function readFile(string $file): string
    {
        $content = file_get_contents($file);
        if ($content === false) {
            throw new RuntimeException('Cannot read ' . $file);
        }

        return $content;
    }

    /**
     * Register hexagonal module ConfigProviders
     */
    private function registerHexagonalConfigProviders(): void
    {
        $configFile = $this->projectRoot . '/backend/config/config.php';
        $content = $this->readFile($configFile);

        // Replace App ConfigProvider with hexagonal module ConfigProviders
        // Try both with and without leading backslash
        $replacement = "Core\\Infrastructure\\Config\\ConfigProvider::class,\n"
            . "    HealthCheck\\Infrastructure\\Config\\ConfigProvider::class,\n"
            . "    Article\\Infrastructure\\Config\\ConfigProvider::class";

        $content = str_replace(
            "App\\Application\\Config\\ConfigProvider::class",
            $replacement,
            $content,
        );

        $content = str_replace(
            "\\App\\Application\\Config\\ConfigProvider::class",
            "\\" . $replacement,
            $content,
        );

        file_put_contents($configFile, $content);
    }

    /**
     * Clear config cache to ensure new ConfigProviders can be loaded
     */
    private function clearConfigCache(): void
    {
        $cacheFile = $this->projectRoot . '/backend/data/cache/config-cache.php';

        if (file_exists($cacheFile)) {
            unlink($cacheFile);
            $this->io->write('  <info>✓</info> Cleared config cache');
        }
    }

    /**
     * Create logs directory with .gitkeep
     */
    private function createLogsDirectory(): void
    {
        $logsDir = $this->projectRoot . '/backend/data/logs';

        if (!is_dir($logsDir)) {
            mkdir($logsDir, 0775, true);
            file_put_contents($logsDir . '/.gitkeep', '');
            $this->io->write('  Created <info>data/logs/</info> directory');
        }
    }

    /**
     * Copy directory recursively
     */
    private function copyDirectoryRecursive(string $source, string $destination): void
    {
        if (!is_dir($source)) {
            return;
        }

        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $files = scandir($source);
        if ($files === false) {
            return;
        }

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $sourcePath = $source . '/' . $file;
            $destPath = $destination . '/' . $file;

            if (is_dir($sourcePath)) {
                $this->copyDirectoryRecursive($sourcePath, $destPath);
                continue;
            }

            $targetName = $this->resolveTemplateFileName($file);
            if ($targetName !== null) {
                copy($sourcePath, $destination . '/' . $targetName);
            }
        }
    }

    /**
     * Resolve a template file name against the selected package groups
     *
     * "Name.<group>.php" is copied as "Name.php" only when <group> was selected,
     * "Name.no-<group>.php" only when it was not. Returns null when the file must be skipped.
     */
    private function resolveTemplateFileName(string $file): ?string
    {
        $matched = preg_match('/^(?<name>[^.]+)\.(?<negated>no-)?(?<group>[a-z-]+)\.php$/', $file, $parts);

        if ($matched !== 1 || ! isset(self::PACKAGE_GROUPS[$parts['group']])) {
            return $file;
        }

        $groupSelected = in_array($parts['group'], $this->selectedPackages, true);
        $wanted = $parts['negated'] === '' ? $groupSelected : ! $groupSelected;

        return $wanted ? $parts['name'] . '.php' : null;
    }

    /**
     * Update project name in composer.json based on directory name
     * Note: This modifies $this->composerDefinition in memory; writeComposerDefinition() persists it.
     */
    private function updateProjectName(): void
    {
        // If still using skeleton name, update it to project-specific name
        $currentName = $this->composerDefinition['name'] ?? '';

        // Only update if using the skeleton's original name
        if ($currentName === 'methorz/mezzio-hexagonal-skeleton') {
            $projectDir = basename($this->projectRoot);

            // Sanitize directory name to match Composer's package name requirements
            $projectName = strtolower($projectDir);
            $projectName = str_replace([' ', '_'], '-', $projectName);
            $projectName = preg_replace('/[^a-z0-9\-._]/', '', $projectName) ?? '';
            $projectName = preg_replace('/[\-._]{2,}/', '-', $projectName) ?? '';
            $projectName = trim($projectName, '-._');

            // Ensure it starts with a letter or number
            if (!empty($projectName) && !preg_match('/^[a-z0-9]/', $projectName)) {
                $projectName = 'app-' . $projectName;
            }

            // Fallback to 'unnamed' if name is empty, invalid, or suggests skeleton/testing
            if (
                empty($projectName) ||
                in_array($projectName, ['backend', 'hexa-skeleton', 'hexaskeleton', 'mezzio-hexagonal-skeleton', 'mezziohexagonalskeleton'], true)
            ) {
                $projectName = 'unnamed';
            }

            // Update in-memory composer definition
            $this->composerDefinition['name'] = "app/{$projectName}";
            $this->composerDefinition['description'] = "Project: {$projectName}";

            $this->io->write("  ✓ Project name set to: <info>app/{$projectName}</info>");
        }
    }

    /**
     * Remove installer from the project
     */
    private function removeInstaller(): void
    {
        $this->io->write('');
        $this->io->write('<info>Cleaning up installer...</info>');

        // Remove installer from autoload
        $this->removeFromAutoload();

        // Remove installer directory
        $installerDir = $this->projectRoot . '/backend/src/SkeletonInstaller';
        $this->recursiveDelete($installerDir);

        // Remove installer scripts from composer.json
        $this->removeInstallerScripts();

        // Always remove root composer.json and quality configs (both architectures use backend/)
        $this->removeRootComposerJson();
        $this->removeRootQualityConfigs();
        $this->removeSkeletonRepositoryFiles();
        $this->pruneDependabotConfig();

        $this->io->write('  <info>✓</info> Installer removed');

        // Replace README with project-specific version
        $this->replaceReadme();
    }

    /**
     * Remove root composer.json after installation
     * Both architectures use backend/composer.json since all PHP code is in backend/
     */
    private function removeRootComposerJson(): void
    {
        $rootComposerJson = $this->projectRoot . '/composer.json';
        $rootComposerLock = $this->projectRoot . '/composer.lock';

        // Delete root composer.json
        if (file_exists($rootComposerJson)) {
            if (@unlink($rootComposerJson)) {
                $this->io->write('  <info>✓</info> Removed root composer.json (use backend/composer.json)');
            } else {
                $this->io->write('  <warning>⚠</warning> Could not remove root composer.json');
            }
        }

        // Delete root composer.lock
        if (file_exists($rootComposerLock)) {
            @unlink($rootComposerLock);
        }
    }

    /**
     * Remove root quality config files after installation
     * Quality configs should only exist in backend/ since all PHP code is there
     */
    private function removeRootQualityConfigs(): void
    {
        $configFiles = [
            'phpcs.xml.dist',
            'phpstan.neon',
            'phpunit.xml.dist',
        ];

        foreach ($configFiles as $file) {
            $filePath = $this->projectRoot . '/' . $file;
            if (file_exists($filePath)) {
                if (@unlink($filePath)) {
                    $this->io->write("  <info>✓</info> Removed root $file (use backend/$file instead)");
                }
            }
        }
    }

    /**
     * Remove files that belong to the skeleton repository, not to the generated project:
     * its CI workflow checks the root composer.json removed above, and its security policy
     * and contribution guide name the skeleton
     */
    private function removeSkeletonRepositoryFiles(): void
    {
        $files = [
            '.github/workflows/ci.yml',
            'SECURITY.md',
            'CONTRIBUTING.md',
        ];

        foreach ($files as $file) {
            $filePath = $this->projectRoot . '/' . $file;
            if (file_exists($filePath)) {
                if (@unlink($filePath)) {
                    $this->io->write("  <info>✓</info> Removed skeleton $file");
                } else {
                    $this->io->write("  <warning>⚠</warning> Could not remove skeleton $file");
                }
            }
        }

        $workflowDir = $this->projectRoot . '/.github/workflows';
        if (is_dir($workflowDir) && scandir($workflowDir) === ['.', '..']) {
            rmdir($workflowDir);
        }
    }

    /**
     * Limit .github/dependabot.yml to what the generated project contains
     *
     * The skeleton watches its root composer.json and its own GitHub workflows. Both are removed
     * above, and Dependabot reports an error for a directory without a manifest.
     */
    private function pruneDependabotConfig(): void
    {
        $file = $this->projectRoot . '/.github/dependabot.yml';
        $contents = file_exists($file) ? file_get_contents($file) : false;

        if ($contents === false) {
            return;
        }

        $pruned = str_replace("      - \"/\"\n", '', $contents);
        $pruned = preg_replace('/^  - package-ecosystem: github-actions\n(?:    .*\n)*\n?/m', '', $pruned);

        if ($pruned === null || file_put_contents($file, $pruned) === false) {
            $this->io->write('  <warning>⚠</warning> Could not adjust .github/dependabot.yml');

            return;
        }

        $this->io->write('  <info>✓</info> Limited .github/dependabot.yml to the generated project');
    }

    /**
     * Replace skeleton README with project-specific README
     */
    private function replaceReadme(): void
    {
        $readmeFile = $this->architectureStyle === 'hexagonal'
            ? 'README.hexagonal.md'
            : 'README.minimal.md';

        $readmeSource = __DIR__ . '/Resources/' . $readmeFile;
        $readmeTarget = $this->projectRoot . '/README.md';

        if (file_exists($readmeSource) && file_exists($readmeTarget)) {
            copy($readmeSource, $readmeTarget);
            $this->io->write('  <info>✓</info> README updated for new project');
        }

        // Copy ARCHITECTURE.md for hexagonal projects
        if ($this->architectureStyle === 'hexagonal') {
            $archSource = __DIR__ . '/Resources/ARCHITECTURE.hexagonal.md';
            $archTarget = $this->projectRoot . '/ARCHITECTURE.md';

            if (file_exists($archSource)) {
                copy($archSource, $archTarget);
                $this->io->write('  <info>✓</info> ARCHITECTURE.md added');
            }
        }
    }

    /**
     * Remove installer namespace from autoload
     */
    private function removeFromAutoload(): void
    {
        $autoload = $this->definitionSection('autoload');
        if (! is_array($autoload['psr-4'] ?? null)) {
            return;
        }

        unset($autoload['psr-4']['SkeletonInstaller\\']);
        $this->composerDefinition['autoload'] = $autoload;
    }

    /**
     * Remove installer scripts from composer.json
     *
     * setup-installer calls this installer; post-create-project-cmd starts setup.sh, which deletes
     * itself after a successful setup.
     */
    private function removeInstallerScripts(): void
    {
        $scripts = $this->definitionSection('scripts');
        unset($scripts['setup-installer'], $scripts['post-create-project-cmd']);
        $this->composerDefinition['scripts'] = $scripts;
    }

    /**
     * Recursively delete a directory
     */
    private function recursiveDelete(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        $files = scandir($directory);
        if ($files === false) {
            return;
        }

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $path = $directory . '/' . $file;

            if (is_dir($path)) {
                $this->recursiveDelete($path);
            } else {
                unlink($path);
            }
        }

        rmdir($directory);
    }
}
