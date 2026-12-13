<?php declare(strict_types=1);

namespace App\Modules\Customer\Address\Exception;

use App\Lib\Exception\BusinessException;

final class CustomerAddressDoesNotBelongToCustomerException extends BusinessException
{
}
