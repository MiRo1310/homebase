<?php

namespace App\Repository\Device;

use App\Interface\Specification;
use Doctrine\ORM\QueryBuilder;


class DeviceRessourcesUpdatesByIdSpecification implements Specification
{
    public function __construct(private readonly string $id)
    {
    }

    public function getAlias(): string
    {
        return "d";
    }

    public function buildQueryBuilder(QueryBuilder $qb): QueryBuilder
    {
        return $qb
            ->leftJoin("d.updates", "u")
            ->leftJoin("d.ressource", "r")
            ->addSelect("u", "r")
            ->andWhere("{$this->getAlias()}.id = :id")
            ->setParameter('id', $this->id);
    }
}
