<?php

namespace App\Modules\Pim\DeliveryNote\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class CreateDeliveryNoteRequestDto
{
    #[Assert\NotBlank(message: "DeliveryNoteCustomerBlank")]
    public string $customerId;

    #[Assert\NotBlank(message: "DeliveryNoteDateBlank")]
    public string $deliveryDate;

    public ?string $pickupDate = null;

    #[Assert\Type('bool')]
    public bool $delivery = false;

    #[Assert\Length(min: 2, max: 255, minMessage: "ShortDescriptionTooShort", maxMessage: "ShortDescriptionTooLong")]
    public ?string $shortDescription = null;

    #[Assert\Length(min: 2, max: 255, minMessage: "PrivateDescriptionTooShort", maxMessage: "PrivateDescriptionTooLong")]
    public ?string $privateDescription = null;

    public ?string $assignment = null;

    /** @var DeliveryNoteProductDto[] */
    #[Assert\NotBlank(message: "DeliveryNoteProductsBlank")]
    #[Assert\Valid]
    public array $deliveryNoteProducts = [];

    public ?string $shippingAddressId = null;

    public ?string $billingAddressId = null;

    #[Assert\GreaterThanOrEqual(1, message: "AdultGuestsTooLow")]
    public ?int $adultGuests = null;

    #[Assert\GreaterThanOrEqual(0, message: "ChildGuestsTooLow")]
    public ?int $childGuests = null;

    #[Assert\Type('bool')]
    public bool $callBefore;
}
