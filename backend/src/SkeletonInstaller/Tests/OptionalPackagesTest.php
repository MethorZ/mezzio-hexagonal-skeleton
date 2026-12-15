<?php

declare(strict_types=1);

namespace SkeletonInstaller\Tests;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use SkeletonInstaller\OptionalPackages;

use function bin2hex;
use function copy;
use function dirname;
use function file_exists;
use function file_get_contents;
use function is_array;
use function is_dir;
use function json_decode;
use function mkdir;
use function random_bytes;
use function rmdir;
use function scandir;
use function sys_get_temp_dir;
use function unlink;

use const JSON_THROW_ON_ERROR;

/**
 * Runs the installer against a copy of the skeleton and checks the generated project
 */
final class OptionalPackagesTest extends TestCase
{
    private const array SKELETON_FILES = [
        'composer.json',
        'README.md',
        'phpcs.xml.dist',
        'phpstan.neon',
        'phpunit.xml.dist',
        'backend/composer.json',
        'SECURITY.md',
        'CONTRIBUTING.md',
        '.github/workflows/ci.yml',
        '.github/dependabot.yml',
    ];

    private const array SKELETON_DIRECTORIES = [
        'backend/bin',
        'backend/config',
        'backend/src/App',
    ];

    private string $workspace;
    private string $projectRoot;

    protected function setUp(): void
    {
        $this->workspace = sys_get_temp_dir() . '/skeleton-installer-' . bin2hex(random_bytes(6));
        $this->projectRoot = $this->workspace . '/my-shop';

        $skeletonRoot = dirname(__DIR__, 4);
        foreach (self::SKELETON_DIRECTORIES as $directory) {
            $this->copyDirectory($skeletonRoot . '/' . $directory, $this->projectRoot . '/' . $directory);
        }
        foreach (self::SKELETON_FILES as $file) {
            $target = $this->projectRoot . '/' . $file;
            if (! is_dir(dirname($target))) {
                mkdir(dirname($target), 0755, true);
            }
            copy($skeletonRoot . '/' . $file, $target);
        }
    }

    protected function tearDown(): void
    {
        $this->deleteDirectory($this->workspace);
    }

    public function testMinimalProjectPersistsNameAndDropsInstallerEntries(): void
    {
        $this->install('1');

        $composer = $this->backendComposer();
        self::assertSame('app/my-shop', $composer['name']);
        self::assertSame('Project: my-shop', $composer['description']);
        self::assertSame(['App\\' => 'src/App/'], $composer['autoload']['psr-4']);
        self::assertArrayNotHasKey('setup-installer', $composer['scripts']);
        self::assertArrayNotHasKey('post-create-project-cmd', $composer['scripts']);
        self::assertFileDoesNotExist($this->projectRoot . '/composer.json');
    }

    public function testInstallerRemovesFilesOfTheSkeletonRepository(): void
    {
        $this->install('2');

        // The skeleton's CI, security policy and contribution guide do not apply to the new project
        self::assertFileDoesNotExist($this->projectRoot . '/.github/workflows/ci.yml');
        self::assertFileDoesNotExist($this->projectRoot . '/SECURITY.md');
        self::assertFileDoesNotExist($this->projectRoot . '/CONTRIBUTING.md');
    }

    public function testDependabotOnlyCoversWhatExistsInTheGeneratedProject(): void
    {
        $this->install('2');

        self::assertFileExists($this->projectRoot . '/.github/dependabot.yml');
        $dependabot = file_get_contents($this->projectRoot . '/.github/dependabot.yml');
        self::assertIsString($dependabot);

        // The root composer.json and the skeleton's workflows are removed, backend/ and the Dockerfiles stay
        self::assertStringContainsString('package-ecosystem: composer', $dependabot);
        self::assertStringContainsString('"/backend"', $dependabot);
        self::assertStringNotContainsString('- "/"', $dependabot);
        self::assertStringNotContainsString('github-actions', $dependabot);
        self::assertStringContainsString('package-ecosystem: docker', $dependabot);
        self::assertStringContainsString('"/docker/backend"', $dependabot);
        self::assertStringContainsString('"/docker/installer"', $dependabot);
    }

    public function testOpenApiAddsDocsScriptToBackendComposerJson(): void
    {
        $this->install('1', ['openapi-generator']);

        $composer = $this->backendComposer();
        self::assertSame('^2.0', $composer['require']['methorz/openapi-generator']);
        self::assertSame(
            'php bin/console openapi:generate config/autoload/openapi.yaml',
            $composer['scripts']['docs'],
        );
        self::assertSame(['@cs-check', '@analyze', '@test', '@docs'], $composer['scripts']['check']);
        self::assertArrayHasKey('docs', $composer['scripts-descriptions']);
        self::assertFileExists($this->projectRoot . '/backend/bin/console');
        self::assertFileExists($this->projectRoot . '/backend/config/autoload/openapi.yaml');
    }

    public function testHexagonalProjectWiresModulesFromInfrastructure(): void
    {
        $this->install('2');

        $composer = $this->backendComposer();
        self::assertSame(
            ['Core\\' => 'src/Core/', 'HealthCheck\\' => 'src/HealthCheck/', 'Article\\' => 'src/Article/'],
            $composer['autoload']['psr-4'],
        );
        self::assertSame([], $composer['autoload-dev']['psr-4']);
        self::assertStringContainsString(
            '"psr-4": {}',
            $this->read($this->projectRoot . '/backend/composer.json'),
        );
        self::assertArrayHasKey('ramsey/uuid', $composer['require']);

        $config = $this->read($this->projectRoot . '/backend/config/config.php');
        self::assertStringContainsString('HealthCheck\Infrastructure\Config\ConfigProvider::class', $config);
        self::assertStringContainsString('Article\Infrastructure\Config\ConfigProvider::class', $config);
        self::assertStringNotContainsString('Application\Config\ConfigProvider', $config);

        foreach (['Core', 'HealthCheck', 'Article'] as $module) {
            $moduleDir = $this->projectRoot . '/backend/src/' . $module;
            self::assertFileExists($moduleDir . '/Infrastructure/Config/ConfigProvider.php');
            self::assertDirectoryDoesNotExist($moduleDir . '/Application/Config');
        }
    }

    public function testHexagonalSummaryNamesTheCoreModule(): void
    {
        $output = $this->install('2');

        self::assertStringContainsString('Core/', $output);
        self::assertStringNotContainsString('Base/', $output);
    }

    public function testMinimalConsoleRegistersTheExampleCommand(): void
    {
        $output = $this->install('1', ['Symfony Console']);

        self::assertFileExists($this->projectRoot . '/backend/src/App/Application/Command/HealthCheckCommand.php');
        self::assertStringContainsString(
            'App\Application\Command\HealthCheckCommand',
            $this->read($this->projectRoot . '/backend/bin/console'),
        );
        self::assertStringContainsString('php bin/console app:health-check', $output);
    }

    public function testHexagonalConsoleDoesNotPromiseAnExampleCommand(): void
    {
        $output = $this->install('2', ['Symfony Console']);

        self::assertFileExists($this->projectRoot . '/backend/bin/console');
        self::assertStringNotContainsString('app:health-check', $output);
        self::assertStringContainsString('php bin/console list', $output);
    }

    /**
     * @param list<string> $acceptedQuestions
     */
    private function install(string $architecture, array $acceptedQuestions = []): string
    {
        $io = new ScriptedIo($architecture, $acceptedQuestions);

        (new OptionalPackages($io, $this->projectRoot))->run();

        return $io->output();
    }

    /**
     * @return array<string, mixed>
     */
    private function backendComposer(): array
    {
        $composer = json_decode(
            $this->read($this->projectRoot . '/backend/composer.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
        self::assertIsArray($composer);

        return $composer;
    }

    private function read(string $file): string
    {
        $content = file_get_contents($file);
        if ($content === false) {
            throw new RuntimeException('Cannot read ' . $file);
        }

        return $content;
    }

    private function copyDirectory(string $source, string $destination): void
    {
        if (! is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $entries = scandir($source);
        self::assertIsArray($entries);
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $source . '/' . $entry;
            if (is_dir($path)) {
                $this->copyDirectory($path, $destination . '/' . $entry);
                continue;
            }

            copy($path, $destination . '/' . $entry);
        }
    }

    private function deleteDirectory(string $directory): void
    {
        if (! file_exists($directory)) {
            return;
        }

        $entries = scandir($directory);
        if (is_array($entries)) {
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }

                $path = $directory . '/' . $entry;
                is_dir($path) ? $this->deleteDirectory($path) : unlink($path);
            }
        }

        rmdir($directory);
    }
}
