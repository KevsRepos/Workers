<?php declare(strict_types=1);

namespace App\Lib\Exception;

/**
 * The request payload violated DTO constraints. DTO constraint messages already are
 * fixed identifiers (e.g. "EmailAddressNotValid"); all of them are exposed. A violation
 * whose message is no identifier is exposed as the generic "RequestValidationFailed".
 */
final class RequestValidationFailedException extends BusinessException
{
    /** @var list<string> */
    private array $violationIdentifiers = [];

    /**
     * @param list<string> $violationMessages
     */
    public static function withViolationMessages(array $violationMessages, ?\Throwable $previous = null): self
    {
        $exception = new self($previous);

        $identifiers = array_map(
            static fn(string $message): string => preg_match('/^[A-Z][A-Za-z0-9]*$/', $message) === 1
                ? $message
                : 'RequestValidationFailed',
            $violationMessages,
        );
        $exception->violationIdentifiers = array_values(array_unique($identifiers));

        return $exception;
    }

    public function getErrorIdentifiers(): array
    {
        return $this->violationIdentifiers !== [] ? $this->violationIdentifiers : parent::getErrorIdentifiers();
    }

    public function getHttpStatus(): int
    {
        return 422;
    }
}
