<?php

namespace App\Repository\OsVersionSupport;

use App\Interface\Specification;
use Doctrine\ORM\QueryBuilder;

class OsVersionByNameAndOsIdSpecification implements Specification
{
    public function __construct(
        private string $name,
        private string $osId
    )
    {
    }

    public function getAlias(): string
    {
        return "o";
    }

    public function buildQueryBuilder(QueryBuilder $qb): QueryBuilder
    {
        return $qb
            ->andWhere("o.name = :name and o.osId = :osId")
            ->setParameter("name", $this->name)
            ->setParameter("osId", $this->osId);
    }
}
