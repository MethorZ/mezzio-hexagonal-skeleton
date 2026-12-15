<?php

declare(strict_types=1);

namespace Article\Tests\Infrastructure\Config;

use Article\Infrastructure\Config\ConfigProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConfigProviderTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function writeRoutes(): iterable
    {
        yield 'create' => ['article.create'];
        yield 'update' => ['article.update'];
        yield 'delete' => ['article.delete'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function readRoutes(): iterable
    {
        yield 'list' => ['article.list'];
        yield 'get' => ['article.get'];
    }

    #[DataProvider('writeRoutes')]
    public function testWriteRouteRequiresAuthentication(string $name): void
    {
        $route = $this->route($name);

        // Only "required" and "scopes" are accepted by methorz/jwt-auth-middleware
        self::assertSame(['auth' => ['required' => true]], $route['options'] ?? null);
    }

    #[DataProvider('readRoutes')]
    public function testReadRouteStaysPublic(string $name): void
    {
        self::assertArrayNotHasKey('options', $this->route($name));
    }

    /**
     * @return array<string, mixed>
     */
    private function route(string $name): array
    {
        foreach ((new ConfigProvider())->getRoutes() as $route) {
            if ($route['name'] === $name) {
                return $route;
            }
        }

        self::fail(sprintf('Route "%s" is not configured', $name));
    }
}
