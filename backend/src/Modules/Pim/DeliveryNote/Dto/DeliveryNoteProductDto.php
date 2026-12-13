<?php

namespace App\Modules\Pim\DeliveryNote\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class DeliveryNoteProductDto
{
    public ?string $id = null;

    #[Assert\NotBlank(message: "DeliveryNoteProductIdBlank")]
    public string $productId;

    #[Assert\Positive(message: "DeliveryNoteProductQuantityNotPositive")]
    public ?float $quantity = null;
}