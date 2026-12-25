<?php

namespace App\Repository\Log;

use App\Components\Datatable\Table;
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

    /**
     * @param Table<Log> $table
     * @return list<Log>
     * Maybe move to Specification Repository
     */
    public function logsByTable(Table $table): array
    {
        $qb = $this->createQueryBuilder("j");

        foreach ($table->activeFilters() as $filter => $values) {
            if (!is_array($values)) {
                continue;

            }
            $qb->andWhere('j.' . $filter . ' IN (:' . $filter . ')')
                ->setParameter($filter, $values);
        }

        $field = $table->activeSort()->field;
        $dir = $table->activeSort()->dir?->value;
        if ($field && $dir) {
            $qb->orderBy('j.' . $field, $dir);
        }
        $qb->setFirstResult($table->offset())
            ->setMaxResults($table->itemsPerPage());

        return $qb->getQuery()
            ->execute();
    }
}
