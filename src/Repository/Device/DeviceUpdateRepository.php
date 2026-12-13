<?php

namespace App\Repository\Device;

use App\Entity\DeviceUpdate;
use App\Repository\SpecificationRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends SpecificationRepository<DeviceUpdate>
 */
class DeviceUpdateRepository extends SpecificationRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeviceUpdate::class);
    }

    /**
     * @return array<string, int>
     */
    public function getUpdates(): array
    {
        return $this->createQueryBuilder("du")
            ->select('COUNT(du.id) AS total')
            ->addSelect('SUM(CASE WHEN du.origin LIKE :origin THEN 1 ELSE 0 END) AS security')
            ->setParameter('origin', '%security%')
            ->getQuery()
            ->getSingleResult();
    }
}
