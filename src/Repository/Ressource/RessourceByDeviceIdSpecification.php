<?php

namespace App\Repository\Ressource;

use App\Interface\Specification;
use Doctrine\ORM\QueryBuilder;

class RessourceByDeviceIdSpecification implements Specification

{
    public function __construct(
        private int $deviceId
    )
    {
    }

    public function getAlias(): string
    {
        return "r";
    }

    public function buildQueryBuilder(QueryBuilder $qb): QueryBuilder
    {
        return $qb
            ->andWhere("{$this->getAlias()}.device = :id")
            ->setParameter('id', $this->deviceId);
    }
}
