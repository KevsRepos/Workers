<?php declare(strict_types=1);

namespace App\Lib;

use App\Lib\Exception\AppException;
use App\Lib\Exception\ForbiddenException;
use App\Lib\Exception\InvalidRequestException;
use App\Lib\Exception\MethodNotAllowedException;
use App\Lib\Exception\RequestValidationFailedException;
use App\Lib\Exception\RouteNotFoundException;
use App\Lib\Exception\UnauthenticatedException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Single place that turns every exception (controller, service, routing, security, payload mapping)
 * into the unified error response, so controllers need no try/catch of their own.
 */
#[AsEventListener(event: 'kernel.exception')]
final class ExceptionListener
{
    public function __construct(private ErrorResponseFactory $errorResponseFactory)
    {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $throwable = $event->getThrowable();

        $mapped = $throwable instanceof HttpExceptionInterface ? $this->map($throwable) : null;

        // AppExceptions pass through; anything else unmapped becomes UnexpectedError (keeping the status of framework HTTP errors)
        $event->setResponse($this->errorResponseFactory->fromThrowable($mapped ?? $throwable));
    }

    private function map(HttpExceptionInterface $exception): ?AppException
    {
        $previous = $exception->getPrevious();

        return match ($exception->getStatusCode()) {
            400 => new InvalidRequestException(previous: $exception),
            401 => new UnauthenticatedException(previous: $exception),
            403 => new ForbiddenException(previous: $exception),
            404 => new RouteNotFoundException(previous: $exception),
            405 => new MethodNotAllowedException(previous: $exception),
            422 => RequestValidationFailedException::withViolationMessages(
                $previous instanceof ValidationFailedException
                    ? array_map(
                        static fn(ConstraintViolationInterface $violation): string => (string) $violation->getMessage(),
                        iterator_to_array($previous->getViolations()),
                    )
                    : [],
                $exception,
            ),
            default => null,
        };
    }
}
