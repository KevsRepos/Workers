<?php declare(strict_types=1);

namespace App\Modules\Pim\DeliveryNote\OrderPreset;

use App\Lib\Success;
use App\Modules\Pim\DeliveryNote\OrderPreset\Dto\CreateOrderPresetRequestDto;
use App\Modules\Pim\DeliveryNote\OrderPreset\Dto\UpdateOrderPresetRequestDto;
use App\Modules\Pim\DeliveryNote\OrderPreset\Exception\OrderPresetNotFoundException;
use App\Modules\Pim\DeliveryNote\OrderPreset\Exception\OrderPresetProductNotFoundException;

final class Service
{
    public function __construct(
        private Repository $repo,
        private Factory $factory,
    ) {}

    /** @return OrderPreset[] */
    public function list(): array
    {
        return $this->repo->findAllOrdered();
    }

    /**
     * @throws OrderPresetNotFoundException
     */
    public function getById(string $id): OrderPreset
    {
        $orderPreset = $this->repo->findById($id);
        if (!$orderPreset) {
            throw new OrderPresetNotFoundException();
        }

        return $orderPreset;
    }

    /**
     * @throws OrderPresetProductNotFoundException
     */
    public function save(CreateOrderPresetRequestDto $data): Success
    {
        $orderPreset = $this->factory->create($data->name);

        foreach ($this->factory->createItems($orderPreset, $data->productIds) as $item) {
            $orderPreset->items->add($item);
        }

        $this->repo->save($orderPreset, true);

        return new Success('OrderPresetCreated', ['id' => $orderPreset->id]);
    }

    /**
     * @throws OrderPresetNotFoundException
     * @throws OrderPresetProductNotFoundException
     */
    public function update(string $id, UpdateOrderPresetRequestDto $data): Success
    {
        $orderPreset = $this->getById($id);

        $requestedProductIds = array_values(array_unique($data->productIds));
        $existingItems = [];
        foreach ($orderPreset->items as $item) {
            $existingItems[$item->product->id] = $item;
        }

        $productIdsToAdd = array_diff($requestedProductIds, array_keys($existingItems));

        $itemsToAdd = $this->factory->createItems($orderPreset, $productIdsToAdd);

        foreach ($existingItems as $productId => $item) {
            if (!in_array($productId, $requestedProductIds, true)) {
                $orderPreset->items->removeElement($item);
            }
        }

        foreach ($itemsToAdd as $item) {
            $orderPreset->items->add($item);
        }

        $orderPreset->name = $data->name;
        $this->repo->save($orderPreset, true);

        return new Success('OrderPresetUpdated', ['id' => $orderPreset->id]);
    }

    /**
     * @throws OrderPresetNotFoundException
     */
    public function delete(string $id): Success
    {
        $orderPreset = $this->getById($id);

        $this->repo->remove($orderPreset, true);

        return new Success('OrderPresetDeleted', ['id' => $id]);
    }
}
