<?php declare(strict_types=1);

namespace App\Modules\Customer\Address;

use App\Modules\Customer\Address\Dto\CreateCustomerAddressRequestDto;
use App\Lib\Success;
use App\Modules\Customer\Address\Dto\AddressResponseDto;
use App\Modules\Customer\Address\Exception\CustomerAddressNotFoundException;
use App\Modules\Customer\Exception\CustomerNotFoundException;
use App\Modules\Customer\Service as CustomerService;

final class Service
{
    public function __construct(
        private Repository $repo,
        private Factory $factory,
        private CustomerService $customerService,
    ) {}

    /**
     * @throws CustomerNotFoundException
     */
    public function save(string $customerId, CreateCustomerAddressRequestDto $data): Success
    {
        $address = $this->factory->create(
            $data->street,
            $data->houseNumber,
            $data->postalCode,
            $data->city,
            $data->country,
            $customerId
        );

        $this->repo->save($address, true);

        if ($data->standardShippingAddress) {
            $this->customerService->setDefaultShippingAddress($address);
        }
        if ($data->standardBillingAddress) {
            $this->customerService->setDefaultBillingAddress($address);
        }

        return new Success("CustomerAddressCreated", [new AddressResponseDto(
            $address->id,
            $address->street,
            $address->houseNumber,
            $address->postalCode,
            $address->city,
            $address->country,
            $address->defaultShippingAddress,
            $address->defaultBillingAddress
        )]);
    }

    /**
     * @return list<CustomerAddress>
     */
    public function listAddresses(): array
    {
        return $this->repo->findAll();
    }

    /**
     * @return list<AddressResponseDto>
     */
    public function listAddressesByCustomerId(string $customerId): array
    {
        $addresses = $this->repo->findByCustomerId($customerId);

        $responseAddresses = array_map(
            fn($address) => new AddressResponseDto(
                $address->id,
                $address->street,
                $address->houseNumber,
                $address->postalCode,
                $address->city,
                $address->country,
                $address->defaultShippingAddress,
                $address->defaultBillingAddress
            ),
            $addresses
        );

        return $responseAddresses;
    }

    /**
     * @throws CustomerAddressNotFoundException
     */
    public function getAddress(string $id): CustomerAddress
    {
        return $this->repo->find($id)
            ?? throw new CustomerAddressNotFoundException();
    }
}
