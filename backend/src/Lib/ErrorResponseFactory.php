<?php declare(strict_types=1);

namespace App\Lib;

use App\Lib\Exception\AppException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Turns a throwable into the unified error response: {"errors": ["<Identifier>", ...]} plus HTTP status.
 */
final class ErrorResponseFactory
{
    public const UNEXPECTED_ERROR_IDENTIFIER = 'UnexpectedError';

    public function fromThrowable(\Throwable $throwable): JsonResponse
    {
        if (!$throwable instanceof AppException) {
            // Unknown failure: expose nothing, but keep the status of framework HTTP errors (415, 429 ...)
            $status = $throwable instanceof HttpExceptionInterface ? $throwable->getStatusCode() : 500;

            return new JsonResponse(['errors' => [self::UNEXPECTED_ERROR_IDENTIFIER]], $status);
        }

        return new JsonResponse(['errors' => $throwable->getErrorIdentifiers()], $throwable->getHttpStatus());
    }
}
