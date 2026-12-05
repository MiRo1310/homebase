<?php

namespace App\Repository;


use App\Interface\Specification;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;

/**
 * @template T of object
 * @extends ServiceEntityRepository<T>
 */
abstract class SpecificationRepository extends ServiceEntityRepository
{
    /** @return list<T> */
    public function findBySpecification(Specification $specification): array
    {
        $queryBuilder = $this->createQueryBuilder($specification->getAlias());
        $queryBuilder = $specification->buildQueryBuilder($queryBuilder);
        return $queryBuilder->getQuery()->getResult();
    }

    /** @return T */
    public function findOneBySpecification(Specification $specification): ?object
    {
        $queryBuilder = $this->createQueryBuilder($specification->getAlias());
        $queryBuilder = $specification->buildQueryBuilder($queryBuilder);
        return $queryBuilder->getQuery()->getOneOrNullResult();
    }

    /** @return T */
    public function findOneById(string $id): ?object
    {
        $queryBuilder = $this->createQueryBuilder("d");
        $queryBuilder
            ->andWhere("d.id = :id")
            ->setParameter('id', $id);
        return $queryBuilder->getQuery()->getOneOrNullResult();
    }
}
