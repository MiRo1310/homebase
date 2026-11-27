<?php

namespace App\Repository\Ressource;

use App\Entity\Ressource;
use App\Repository\SpecificationRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends SpecificationRepository<Ressource>
 */
class RessourceRepository extends SpecificationRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ressource::class);
    }
}
