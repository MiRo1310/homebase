<?php

namespace App\Repository\Log;

use App\Interface\Specification;
use Doctrine\ORM\QueryBuilder;

class LogsByTimeWindowSpecification implements Specification
{
    public const int TIME_WINDOW_MINUTES = 24 * 60 + 30;

    public function getAlias(): string
    {
        return "l";
    }

    public function buildQueryBuilder(QueryBuilder $qb): QueryBuilder
    {
        return $qb
            ->andWhere("l.lastSeenAt > :d")
            ->orderBy("l.lastSeenAt", "DESC")
            ->setParameter("d", new \DateTimeImmutable()->modify("-" . self::TIME_WINDOW_MINUTES . " minute"));
    }
}
