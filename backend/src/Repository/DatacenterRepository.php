<?php

namespace App\Repository;

use App\Entity\Datacenter;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Datacenter>
 */
class DatacenterRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Datacenter::class);
    }

    /**
     * @return Datacenter[]
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('d')
            ->addSelect('city')
            ->join('d.city', 'city')
            ->orderBy('city.name', 'ASC')
            ->addOrderBy('d.code', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
