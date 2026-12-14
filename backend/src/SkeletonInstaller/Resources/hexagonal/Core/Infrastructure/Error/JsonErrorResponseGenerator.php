<?php

declare(strict_types=1);

namespace Core\Infrastructure\Error;

use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

use function error_log;
use function explode;
use function is_int;
use function json_encode;
use function method_exists;
use function sprintf;

use const JSON_INVALID_UTF8_SUBSTITUTE;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/**
 * JSON Error Response Generator
 *
 * Renders uncaught exceptions for Mezzio's ErrorHandler as JSON.
 *
 * - The configured status map (`error_handler.status_map`, exception class => 4xx/5xx status)
 *   wins; it matches subclasses too and the first matching entry is used. It gives exceptions
 *   from libraries a status, for example 401 for methorz/jwt-auth-middleware without
 *   methorz/http-problem-details.
 * - Otherwise exceptions exposing getStatusCode() with a 4xx/5xx value keep that status
 *   (Core\Domain\Exception\DomainException defaults to 400); everything else becomes 500.
 * - Client errors (4xx) show the exception message.
 * - Server errors (5xx) are written to the PHP error log and only show details when `debug` is enabled.
 *
 * methorz/http-problem-details replaces this output with RFC 7807 responses when it is installed,
 * because its middleware runs inside the ErrorHandler.
 */
final readonly class JsonErrorResponseGenerator
{
    /**
     * @param array<class-string<Throwable>, int> $statusMap exception class => status (400-599), first match wins
     */
    public function __construct(
        private bool $debug,
        private array $statusMap = [],
    ) {
        foreach ($statusMap as $class => $status) {
            // Never let a configuration error turn an exception into a success or redirect response
            if ($status < 400 || $status > 599) {
                throw new InvalidArgumentException(sprintf(
                    'error_handler.status_map: status for "%s" must be between 400 and 599, got %d',
                    $class,
                    $status,
                ));
            }
        }
    }

    public function __invoke(
        Throwable $exception,
        ServerRequestInterface $request,
        ResponseInterface $response,
    ): ResponseInterface {
        $status   = $this->resolveStatusCode($exception);
        $response = $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');

        if ($status >= 500) {
            error_log(sprintf(
                "Uncaught %s: %s in %s:%d\nStack trace:\n%s",
                $exception::class,
                $exception->getMessage(),
                $exception->getFile(),
                $exception->getLine(),
                $exception->getTraceAsString(),
            ));
        }

        $payload = [
            'status'  => $status,
            'error'   => $response->getReasonPhrase(),
            'message' => $status < 500 || $this->debug
                ? $exception->getMessage()
                : 'An unexpected error occurred.',
        ];

        if ($this->debug) {
            $payload['exception'] = $exception::class;
            $payload['file']      = $exception->getFile();
            $payload['line']      = $exception->getLine();
            $payload['trace']     = explode("\n", $exception->getTraceAsString());
        }

        $response->getBody()->write(
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
        );

        return $response;
    }

    private function resolveStatusCode(Throwable $exception): int
    {
        foreach ($this->statusMap as $class => $status) {
            if ($exception instanceof $class) {
                return $status;
            }
        }

        if (! method_exists($exception, 'getStatusCode')) {
            return 500;
        }

        $status = $exception->getStatusCode();

        return is_int($status) && $status >= 400 && $status <= 599 ? $status : 500;
    }
}
