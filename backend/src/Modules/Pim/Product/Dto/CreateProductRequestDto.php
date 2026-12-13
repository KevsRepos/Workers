<?php

namespace App\Modules\Pim\Product\Dto;

use Symfony\Component\Validator\Constraints as Assert;
use App\Modules\Pim\Product\ProductUnit;

class CreateProductRequestDto
{
    #[Assert\NotBlank(message: "ProductNameBlank")]
    #[Assert\Length(min: 3, max: 255, minMessage: "ProductNameTooShort", maxMessage: "ProductNameTooLong")]
    public string $name;

    #[Assert\Type('numeric')]
    #[Assert\GreaterThanOrEqual(0, message: "ProductSalesPriceNegative")]
    public ?int $salesPrice = null;

    // #[Assert\NotBlank]
    public ?string $depositId = null;

    // #[Assert\Type('bool')]
    // public bool $bundable = false;

    #[Assert\Type('bool')]
    public bool $sellable = false;

    #[Assert\Type('bool')]
    public bool $rentable = false;

    #[Assert\GreaterThanOrEqual(1, message: "QuantityInCrateTooLow")]
    public ?int $quantityInCrate = null;

    #[Assert\NotBlank]
    public ProductUnit $unit;
}
