<?php

namespace App\Repository\ReleaseInfo;

use App\Interface\Specification;
use Doctrine\ORM\QueryBuilder;

readonly class ReleaseInfoByNameSpecification implements Specification
{
    public function __construct(private string $name)
    {

    }

    public function getAlias(): string
    {
        return "r";
    }

    public function buildQueryBuilder(QueryBuilder $qb): QueryBuilder
    {
        return $qb
            ->andWhere("r.name = :name")
            ->setParameter("name", $this->name);
    }
}
