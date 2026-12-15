<?php

namespace App\Repository\Log;

use App\Entity\Log;
use App\Repository\SpecificationRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends SpecificationRepository<Log>
 */
class LogRepository extends SpecificationRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Log::class);
    }

    public function removeExpiredLogs(int $days): int
    {
        return $this->createQueryBuilder("l")
            ->delete()
            ->andWhere("l.createdAt < :date")
            ->setParameter("date", new \DateTimeImmutable()->modify("-" . $days . "days"))
            ->getQuery()
            ->execute();
    }
}
