<?php

declare(strict_types=1);

namespace App\Repository\Device;

use App\Entity\Device;
use App\Repository\SpecificationRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends SpecificationRepository<Device>
 */
class DeviceRepository extends SpecificationRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Device::class);
    }

    /**
     * @param string|null $deviceName
     * @return list<Device>
     */
    public function getDevices(?string $deviceName): array
    {
        if ($deviceName) {
            /** @var Device|null $device */
            $device = $this->findOneBySpecification(new DeviceByDeviceNameSpecification($deviceName));

            return $device ? [$device] : [];
        }

        return $this->findAll();
    }

    public function getUpdatingDevicesCount(): int
    {
        return (int)$this->createQueryBuilder("d")
            ->select("count(d.id)")
            ->andWhere("d.upgradeStartedAt is not null")
            ->getQuery()
            ->getSingleScalarResult();
    }

}
