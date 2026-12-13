<?php declare(strict_types=1);

namespace App\Modules\Pim\DeliveryNote\OrderPreset\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class UpdateOrderPresetRequestDto
{
    #[Assert\NotBlank(message: "OrderPresetNameBlank")]
    #[Assert\Length(min: 3, minMessage: "OrderPresetNameTooShort", max: 255, maxMessage: "OrderPresetNameTooLong")]
    public string $name;

    /** @var string[] */
    #[Assert\All([new Assert\NotBlank(), new Assert\Type('string')])]
    #[Assert\Count(min: 2, minMessage: "OrderPresetProductIdsTooFew")]
    public array $productIds = [];
}