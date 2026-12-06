<?php declare(strict_types=1);

namespace App\Modules\Customer\Dto;

use App\Modules\Customer\Address\Dto\AddressResponseDto;

readonly final class CustomerResponseDto
{
    /**
     * @param array<int, AddressResponseDto> $addresses
     */
    public function __construct(
        public ?string $id,
        public ?string $firstName,
        public ?string $surname,
        public bool $company,
        public ?string $companyName,
        public string $displayName,
        public ?string $email,
        public ?string $phoneNumber,
        public ?AddressResponseDto $defaultShippingAddress,
        public ?AddressResponseDto $defaultBillingAddress,
        public array $addresses = []
    ) {}
}