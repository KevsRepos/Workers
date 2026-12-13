<?php

namespace App\Modules\Pim\ProductUnion\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class CreateProductUnionRequestDto
{
    #[Assert\NotBlank(message: "ProductUnionNameBlank")]
    #[Assert\Length(min: 2, max: 255, minMessage: "ProductUnionNameTooShort", maxMessage: "ProductUnionNameTooLong")]
    public string $name;

    /** @var string[] */
    #[Assert\NotBlank(message: "ProductUnionProductsBlank")]
    #[Assert\Count(min: 2, minMessage: "ProductUnionTooFewProducts")]
    #[Assert\All([new Assert\NotBlank(), new Assert\Type('string')])]
    public array $productIds;
}
