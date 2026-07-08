<?php

namespace App\Repository;

use App\Entity\Server;
use App\Server\ServerFilter;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Server>
 */
class ServerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Server::class);
    }

    /**
     * Removes every server together with its disks and returns how many servers
     * were deleted.
     */
    public function deleteAll(): int
    {
        $entityManager = $this->getEntityManager();
        $entityManager->createQuery('DELETE FROM App\Entity\ServerDisk sd')->execute();

        return (int) $entityManager->createQuery('DELETE FROM App\Entity\Server s')->execute();
    }

    /**
     * @return array{items: Server[], total: int}
     */
    public function findPage(ServerFilter $filter, int $page, int $pageSize): array
    {
        $queryBuilder = $this->createQueryBuilder('s')
            ->addSelect('model', 'manufacturer', 'ram', 'datacenter', 'city', 'currency', 'serverDisk', 'disk')
            ->join('s.model', 'model')
            ->join('model.manufacturer', 'manufacturer')
            ->join('s.ram', 'ram')
            ->join('s.datacenter', 'datacenter')
            ->join('datacenter.city', 'city')
            ->join('s.currency', 'currency')
            ->leftJoin('s.disks', 'serverDisk')
            ->leftJoin('serverDisk.disk', 'disk')
            ->orderBy('s.id', 'ASC')
            ->setFirstResult(($page - 1) * $pageSize)
            ->setMaxResults($pageSize);

        $this->applyFilters($queryBuilder, $filter);

        $paginator = new Paginator($queryBuilder->getQuery(), fetchJoinCollection: true);

        return [
            'items' => iterator_to_array($paginator),
            'total' => count($paginator),
        ];
    }

    private function applyFilters(QueryBuilder $queryBuilder, ServerFilter $filter): void
    {
        if (null !== $filter->storageMinGb || null !== $filter->storageMaxGb) {
            $totalStorage = '(SELECT COALESCE(SUM(fd.quantity * fd.capacity), 0) FROM App\Entity\ServerDisk fd WHERE fd.server = s)';

            if (null !== $filter->storageMinGb) {
                $queryBuilder->andWhere($totalStorage.' >= :storageMin')->setParameter('storageMin', $filter->storageMinGb);
            }
            if (null !== $filter->storageMaxGb) {
                $queryBuilder->andWhere($totalStorage.' <= :storageMax')->setParameter('storageMax', $filter->storageMaxGb);
            }
        }

        if (null !== $filter->ramMinGb) {
            $queryBuilder->andWhere('s.ram_capacity >= :ramMin')->setParameter('ramMin', $filter->ramMinGb);
        }
        if (null !== $filter->ramMaxGb) {
            $queryBuilder->andWhere('s.ram_capacity <= :ramMax')->setParameter('ramMax', $filter->ramMaxGb);
        }

        if (null !== $filter->diskType) {
            $queryBuilder
                ->andWhere('EXISTS (SELECT fdt.id FROM App\Entity\ServerDisk fdt JOIN fdt.disk fdisk WHERE fdt.server = s AND fdisk.name = :diskType)')
                ->setParameter('diskType', $filter->diskType);
        }

        if (null !== $filter->datacenterId) {
            $queryBuilder->andWhere('s.datacenter = :datacenter')->setParameter('datacenter', $filter->datacenterId);
        }
    }
}
