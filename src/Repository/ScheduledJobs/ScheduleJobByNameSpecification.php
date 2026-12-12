<?php

namespace App\Repository\ScheduledJobs;

use App\Interface\Specification;
use Doctrine\ORM\QueryBuilder;

class ScheduleJobByNameSpecification implements Specification
{
    public function __construct(private string $name)
    {
    }

    public function getAlias(): string
    {
        return "s";
    }

    public function buildQueryBuilder(QueryBuilder $qb): QueryBuilder
    {
        return $qb
            ->andWhere("s.name = :name")
            ->setParameter("name", $this->name);
    }
}
