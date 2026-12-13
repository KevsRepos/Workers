<?php

namespace App\Modules\Pim\Deposit\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class CreateDepositRequestDto
{
    #[Assert\NotBlank(message: "DepositSingleAmountBlank")]
    #[Assert\GreaterThanOrEqual(0, message: "DepositSingleAmountNegative")]
    public int $singleAmount;

    #[Assert\GreaterThanOrEqual(0, message: "DepositCrateAmountNegative")]
    public ?int $crateAmount = null;
}
