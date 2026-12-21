<?php declare(strict_types=1);

namespace App\Modules\Customer;

use App\Modules\Customer\Address\Dto\AddressResponseDto;
use App\Modules\Customer\Dto\CustomerResponseDto;
use App\Modules\Customer\Dto\CreateCustomerRequestDto;
use App\Modules\Customer\Exception\CustomerNotFoundException;
use App\Lib\Success;
use App\Modules\Customer\Address\CustomerAddress;

final class Service
{
    public function __construct(
        private Repository $repo,
        private Factory $factory,
    ) {}

    public function save(CreateCustomerRequestDto $data): Success
    {
        $customer = $this->factory->create($data);

        $customer = $this->repo->save($customer, true);

        $responseAddresses = array_map(
            fn($address) => new AddressResponseDto(
                $address->id,
                $address->street,
                $address->houseNumber,
                $address->postalCode,
                $address->city,
                $address->country,
                $address->id === $customer->defaultShippingAddress?->id,
                $address->id === $customer->defaultBillingAddress?->id
            ),
            $customer->addresses->toArray()
        );

        $defaultShippingAddress = $customer->defaultShippingAddress ? new AddressResponseDto(
            $customer->defaultShippingAddress->id,
            $customer->defaultShippingAddress->street,
            $customer->defaultShippingAddress->houseNumber,
            $customer->defaultShippingAddress->postalCode,
            $customer->defaultShippingAddress->city,
            $customer->defaultShippingAddress->country,
            true,
            false
        ) : null;

        $defaultBillingAddress = $customer->defaultBillingAddress ? new AddressResponseDto(
            $customer->defaultBillingAddress->id,
            $customer->defaultBillingAddress->street,
            $customer->defaultBillingAddress->houseNumber,
            $customer->defaultBillingAddress->postalCode,
            $customer->defaultBillingAddress->city,
            $customer->defaultBillingAddress->country,
            false,
            true
        ) : null;

        $customerResponse = new CustomerResponseDto(
            $customer->id,
            $customer->firstName,
            $customer->surname,
            $customer->company,
            $customer->companyName,
            $customer->displayName,
            $customer->email,
            $customer->phone,
            $defaultShippingAddress,
            $defaultBillingAddress,
            $responseAddresses
        );

        return new Success("CustomerCreated", ['customer' => $customerResponse]);
    }


    /**
     * @return list<array<string, mixed>>
     */
    public function search(string $query): array
    {
        return $this->repo->search($this->prepareSearchTerms($query));
    }

    /**
     * Splits the query at whitespace and escapes LIKE wildcards in each term.
     *
     * @return list<string>
     */
    public function prepareSearchTerms(string $query): array
    {
        $terms = preg_split('/\s+/', trim($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_map(fn(string $term) => addcslashes($term, '%_\\'), $terms);
    }

    /**
     * @throws CustomerNotFoundException
     */
    public function getById(string $id): Customer
    {
        $customer = $this->repo->findById($id);

        if (!$customer) {
            throw new CustomerNotFoundException();
        }

        return $customer;
    }

    public function createCustomerResponse(Customer $customer): CustomerResponseDto
    {
        $responseAddresses = array_map(
            fn($address) => new AddressResponseDto(
                $address->id,
                $address->street,
                $address->houseNumber,
                $address->postalCode,
                $address->city,
                $address->country,
                $address->id === $customer->defaultShippingAddress?->id,
                $address->id === $customer->defaultBillingAddress?->id
            ),
            $customer->addresses->toArray()
        );

        $defaultShippingAddress = $customer->defaultShippingAddress ? new AddressResponseDto(
            $customer->defaultShippingAddress->id,
            $customer->defaultShippingAddress->street,
            $customer->defaultShippingAddress->houseNumber,
            $customer->defaultShippingAddress->postalCode,
            $customer->defaultShippingAddress->city,
            $customer->defaultShippingAddress->country,
            true,
            false
        ) : null;

        $defaultBillingAddress = $customer->defaultBillingAddress ? new AddressResponseDto(
            $customer->defaultBillingAddress->id,
            $customer->defaultBillingAddress->street,
            $customer->defaultBillingAddress->houseNumber,
            $customer->defaultBillingAddress->postalCode,
            $customer->defaultBillingAddress->city,
            $customer->defaultBillingAddress->country,
            false,
            true
        ) : null;

        $customerResponse = new CustomerResponseDto(
            $customer->id,
            $customer->firstName,
            $customer->surname,
            $customer->company,
            $customer->companyName,
            $customer->displayName,
            $customer->email,
            $customer->phone,
            $defaultShippingAddress,
            $defaultBillingAddress,
            $responseAddresses
        );

        return $customerResponse;
    }

    public function setDefaultShippingAddress(CustomerAddress $address): Success
    {
        $this->repo->saveDefaultShippingAddress($address->customer->id, $address->id);
        return new Success("DefaultShippingAddressSet");
    }

    public function setDefaultBillingAddress(CustomerAddress $address): Success
    {
        $this->repo->saveDefaultBillingAddress($address->customer->id, $address->id);
        return new Success("DefaultBillingAddressSet");
    }
}
