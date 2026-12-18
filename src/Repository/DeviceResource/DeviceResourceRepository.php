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

    public function cpuAverage(): float|null
    {
        $result = $this
            ->createQueryBuilder("r")
            ->select("avg(r.cpuUsagePercent) as avg_cpu")
            ->getQuery()
            ->getResult();
        $avg = (float)($result[0]["avg_cpu"] ?? 0);

        return $avg > 0 ? ((int)($avg * 100)) / 100 : null;
    }

    /** @return array<string> */
    public function findDistinctOsIds(): array
    {
        return $this->createQueryBuilder('r')
            ->select('DISTINCT r.osId')
            ->andWhere('r.osId IS NOT NULL')
            ->getQuery()
            ->getSingleColumnResult();
    }
}
