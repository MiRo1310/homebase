<?php

namespace App\Repository\DeviceResource;

use App\Entity\DeviceResource;
use App\Repository\SpecificationRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends SpecificationRepository<DeviceResource>
 */
class DeviceResourceRepository extends SpecificationRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeviceResource::class);
    }

    public function cpuAverage(): int|null
    {
        $result = $this
            ->createQueryBuilder("r")
            ->select("avg(r.cpuUsagePercent) as avg_cpu")
            ->getQuery()
            ->getResult();
        $avg = $result[0]["avg_cpu"];
        return $avg ? (int)($result[0]["avg_cpu"] * 100) : null;
    }
}
