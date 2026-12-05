<?php declare(strict_types=1);

namespace App\Modules\Pim\DeliveryNote\Dto;

use App\Modules\Customer\Address\Dto\AddressResponseDto;
use App\Modules\Customer\Dto\CustomerResponseDto;
use App\Modules\Pim\DeliveryNote\DeliveryNoteStatus;
use DateTimeImmutable;

readonly final class DeliveryNoteResponseDto
{
    /**
     * @param DeliveryNoteProductResponseDto[] $deliveryNoteProducts
     */
    public function __construct(
        public string $id,
        public CustomerResponseDto $customer,
        public DateTimeImmutable $deliveryDate,
        public ?DateTimeImmutable $pickupDate,
        public bool $delivery,
        public DeliveryNoteStatus $status,
        public ?string $shortDescription,
        public ?string $privateDescription,
        public ?string $assignment,
        public ?AddressResponseDto $shippingAddress,
        public ?AddressResponseDto $billingAddress,
        public ?int $adultGuests,
        public ?int $childGuests,
        public bool $callBefore,
        public array $deliveryNoteProducts,
    ) {}
}
