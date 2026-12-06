<?php declare(strict_types=1);

namespace App\Modules\Customer\Address;

use Doctrine\ORM\EntityManagerInterface;
use App\Modules\Customer\Address\CustomerAddress;

class Repository
{
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    public function save(CustomerAddress $address, bool $flush = false): void
    {
        $this->em->persist($address);
        if ($flush) {
            $this->em->flush();
        }
    }

    // Add list/find helpers as needed
    /**
     * @return list<CustomerAddress>
     */
    public function findAll(): array
    {
        $customerAddresses = $this->em->getRepository(CustomerAddress::class)->findAll();
        return $customerAddresses;
    }

    public function find(string $id): ?CustomerAddress
    {
        return $this->em->getRepository(CustomerAddress::class)->find($id);
    }

    /**
     * @return list<CustomerAddress>
     */
    public function findByCustomerId(string $customerId): array
    {
        return $this->em->getRepository(CustomerAddress::class)
            ->createQueryBuilder('a')
            ->join('a.customer', 'c')
            ->where('c.id = :customerId')
            ->setParameter('customerId', $customerId, 'uuid')
            ->getQuery()
            ->getResult();
    }
}
