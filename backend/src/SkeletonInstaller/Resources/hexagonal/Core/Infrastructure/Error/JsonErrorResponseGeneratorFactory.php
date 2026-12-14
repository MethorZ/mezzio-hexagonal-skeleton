<?php

declare(strict_types=1);

namespace Core\Infrastructure\Error;

use InvalidArgumentException;
use Psr\Container\ContainerInterface;
use Throwable;

use function class_exists;
use function get_debug_type;
use function interface_exists;
use function is_a;
use function is_array;
use function is_int;
use function is_string;
use function sprintf;

final class JsonErrorResponseGeneratorFactory
{
    public function __invoke(ContainerInterface $container): JsonErrorResponseGenerator
    {
        $config = $container->has('config') ? $container->get('config') : [];
        $config = is_array($config) ? $config : [];
        $errorHandler = $config['error_handler'] ?? [];

        if (! is_array($errorHandler)) {
            throw new InvalidArgumentException(sprintf(
                'error_handler must be an array, got %s',
                get_debug_type($errorHandler),
            ));
        }

        return new JsonErrorResponseGenerator(
            ($config['debug'] ?? false) === true,
            $this->statusMap($errorHandler['status_map'] ?? []),
        );
    }

    /**
     * @return array<class-string<Throwable>, int>
     */
    private function statusMap(mixed $map): array
    {
        if (! is_array($map)) {
            throw new InvalidArgumentException(sprintf(
                'error_handler.status_map must be an array of exception class => status, got %s',
                get_debug_type($map),
            ));
        }

        $statusMap = [];

        foreach ($map as $class => $status) {
            if (! is_string($class) || ! $this->isThrowableType($class) || ! is_int($status)) {
                throw new InvalidArgumentException(sprintf(
                    'error_handler.status_map: entry "%s" must map an existing exception class to an int status',
                    $class,
                ));
            }

            $statusMap[$class] = $status;
        }

        return $statusMap;
    }

    /**
     * @phpstan-assert-if-true class-string<Throwable> $class
     */
    private function isThrowableType(string $class): bool
    {
        return (class_exists($class) || interface_exists($class)) && is_a($class, Throwable::class, true);
    }
}
