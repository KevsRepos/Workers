<?php declare(strict_types=1);

namespace App\Lib\Exception;

/**
 * Base class of all application exceptions.
 *
 * Instantiated without arguments. The only exception: when translating a lower-level
 * exception (DB constraint violation, framework HTTP/security exception), pass it as
 * `previous: $e` to keep the cause for debugging.
 * The client only receives the error identifier.
 */
abstract class AppException extends \RuntimeException
{
    public function __construct(?\Throwable $previous = null)
    {
        parent::__construct('', 0, $previous);
    }

    /**
     * UpperCamelCase identifier the frontend reacts on: the class name without the "Exception" suffix,
     * e.g. CustomerNotFoundException -> "CustomerNotFound" (so every subclass has to end in "Exception").
     * The frontend build derives its error codes from
     * the class names the same way, so the class name is the single source of truth.
     */
    public function getErrorIdentifier(): string
    {
        $shortName = (new \ReflectionClass($this))->getShortName();

        return substr($shortName, 0, -strlen('Exception'));
    }

    /**
     * All identifiers exposed to the client; usually just the one of getErrorIdentifier().
     *
     * @return list<string>
     */
    public function getErrorIdentifiers(): array
    {
        return [$this->getErrorIdentifier()];
    }

    abstract public function getHttpStatus(): int;
}
