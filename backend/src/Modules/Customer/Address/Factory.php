<?php declare(strict_types=1);

namespace App\Modules\Customer\Address;

use App\Modules\Customer\Customer;
use App\Modules\Customer\Exception\CustomerNotFoundException;
use Doctrine\ORM\EntityManagerInterface;

class Factory
{
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    /**
     * @throws CustomerNotFoundException
     */
    public function create(
        string $street,
        string $houseNumber,
        string $postalCode,
        string $city,
        ?string $country,
        string $customerId
    ): CustomerAddress {
        $address = new CustomerAddress();
        $address->street = $street;
        $address->houseNumber = $houseNumber;
        $address->postalCode = $postalCode;
        $address->city = $city;
        $address->country = $country;

        // Find Customer entity by raw ID
        $customer = $this->em->getRepository(Customer::class)->find($customerId);

        if (!$customer) {
            throw new CustomerNotFoundException();
        }

        $address->customer = $customer;

        return $address;
    }
}
