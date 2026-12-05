<?php

namespace App\Modules\Pim\Product\Dto;

use Symfony\Component\Validator\Constraints as Assert;
use App\Modules\Pim\Product\ProductUnit;

class CreateProductRequestDto
{
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, max: 255)]
    public string $name;

    #[Assert\Type('numeric')]
    #[Assert\GreaterThanOrEqual(0)]
    public ?int $salesPrice;

    // #[Assert\NotBlank]
    public ?string $depositId;

    // #[Assert\Type('bool')]
    // public bool $bundable = false;

    #[Assert\Type('bool')]
    public bool $sellable = false;

    #[Assert\Type('bool')]
    public bool $rentable = false;

    public ?int $quantityInCrate;

    #[Assert\NotBlank]
    public ProductUnit $unit;
}
