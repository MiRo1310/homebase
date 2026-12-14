<?php

namespace App\Repository\Device;

use App\Interface\Specification;
use Doctrine\ORM\QueryBuilder;


class DeviceInUpdateProcessSpecification implements Specification
{
    public function getAlias(): string
    {
        return "d";
    }

    public function buildQueryBuilder(QueryBuilder $qb): QueryBuilder
    {
        return $qb
            ->andWhere("d.upgradeStartedAt is not null");
    }
}
