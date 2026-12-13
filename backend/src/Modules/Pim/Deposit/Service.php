<?php declare(strict_types=1);

namespace App\Modules\Pim\Deposit;

use App\Modules\Pim\Deposit\Dto\CreateDepositRequestDto;
use App\Modules\Pim\Deposit\Repository;
use App\Lib\Success;
use Symfony\Component\Uid\Uuid;

final class Service
{
    public function __construct(
        private Repository $repo,
        private Factory $factory
    ) {}

    public function save(CreateDepositRequestDto $data): Success
    {
        $deposit = $this->factory->create(
            $data->singleAmount,
            $data->crateAmount
        );

        $this->repo->save($deposit, true);

        return new Success("DepositCreated");
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function list(): array
    {
        return $this->repo->listAll();
    }
}
