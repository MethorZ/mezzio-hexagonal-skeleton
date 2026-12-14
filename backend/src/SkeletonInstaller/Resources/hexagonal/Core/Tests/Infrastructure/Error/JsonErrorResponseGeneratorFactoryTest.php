<?php

declare(strict_types=1);

namespace Core\Tests\Infrastructure\Error;

use Core\Infrastructure\Error\JsonErrorResponseGeneratorFactory;
use InvalidArgumentException;
use Laminas\Diactoros\Response;
use Laminas\Diactoros\ServerRequest;
use Laminas\ServiceManager\ServiceManager;
use LogicException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class JsonErrorResponseGeneratorFactoryTest extends TestCase
{
    public function testReadsTheStatusMapFromConfig(): void
    {
        $generator = (new JsonErrorResponseGeneratorFactory())($this->container([
            'error_handler' => ['status_map' => [LogicException::class => 401]],
        ]));

        $response = $generator(new LogicException('No JWT token found'), new ServerRequest(), new Response());

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testWithoutStatusMapUnknownExceptionsStayServerErrors(): void
    {
        $previous = ini_set('error_log', '/dev/null');

        try {
            $generator = (new JsonErrorResponseGeneratorFactory())($this->container([]));
            $response  = $generator(new RuntimeException('Boom'), new ServerRequest(), new Response());
        } finally {
            ini_set('error_log', $previous === false ? '' : $previous);
        }

        $this->assertSame(500, $response->getStatusCode());
    }

    public function testRejectsAStatusMapThatIsNotAnArray(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('error_handler.status_map');

        (new JsonErrorResponseGeneratorFactory())($this->container(['error_handler' => ['status_map' => 'invalid']]));
    }

    public function testRejectsAnErrorHandlerSectionThatIsNotAnArray(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('error_handler must be an array, got string');

        (new JsonErrorResponseGeneratorFactory())($this->container(['error_handler' => 'invalid']));
    }

    public function testRejectsStatusMapEntriesThatAreNotExceptionClasses(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"stdClass"');

        (new JsonErrorResponseGeneratorFactory())($this->container([
            'error_handler' => ['status_map' => ['stdClass' => 401]],
        ]));
    }

    /**
     * @param array<string, mixed> $config
     */
    private function container(array $config): ServiceManager
    {
        return new ServiceManager(['services' => ['config' => $config]]);
    }
}
