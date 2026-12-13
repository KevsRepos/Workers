<?php declare(strict_types=1);

namespace App\Modules\Customer\Address\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class CreateCustomerAddressRequestDto
{
    #[Assert\NotBlank(message: "CustomerAddressStreetBlank")]
    public string $street;

    #[Assert\NotBlank(message: "CustomerAddressHouseNumberBlank")]
    public string $houseNumber;

    #[Assert\NotBlank(message: "CustomerAddressPostalCodeBlank")]
    public string $postalCode;

    #[Assert\NotBlank(message: "CustomerAddressCityBlank")]
    public string $city;

    public ?string $country = null;

    #[Assert\NotNull]
    public bool $standardShippingAddress = false;

    #[Assert\NotNull]
    public bool $standardBillingAddress = false;
}