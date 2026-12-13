<?php declare(strict_types=1);

namespace App\Lib\Exception;

/**
 * Expected error in the business flow (invalid input, missing entity, conflict ...).
 */
abstract class BusinessException extends AppException
{
    public function getHttpStatus(): int
    {
        return 400;
    }
}
