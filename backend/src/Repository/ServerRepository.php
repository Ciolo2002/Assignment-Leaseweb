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
     * Removes a single server with its disks. Returns false when no server had
     * the given id.
     */
    public function deleteById(int $id): bool
    {
        $entityManager = $this->getEntityManager();
        $entityManager->createQuery('DELETE FROM App\Entity\ServerDisk sd WHERE sd.server = :id')
            ->setParameter('id', $id)
            ->execute();

        $deleted = (int) $entityManager->createQuery('DELETE FROM App\Entity\Server s WHERE s.id = :id')
            ->setParameter('id', $id)
            ->execute();

        return $deleted > 0;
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

    public function findOneWithRelations(int $id): ?Server
    {
        return $this->createQueryBuilder('s')
            ->addSelect('model', 'manufacturer', 'ram', 'datacenter', 'city', 'currency', 'serverDisk', 'disk')
            ->join('s.model', 'model')
            ->join('model.manufacturer', 'manufacturer')
            ->join('s.ram', 'ram')
            ->join('s.datacenter', 'datacenter')
            ->join('datacenter.city', 'city')
            ->join('s.currency', 'currency')
            ->leftJoin('s.disks', 'serverDisk')
            ->leftJoin('serverDisk.disk', 'disk')
            ->where('s.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    private function applyFilters(QueryBuilder $queryBuilder, ServerFilter $filter): void
    {
        $totalStorage = static fn (string $alias): string => sprintf(
            '(SELECT COALESCE(SUM(%1$s.quantity * %1$s.capacity), 0) FROM App\Entity\ServerDisk %1$s WHERE %1$s.server = s)',
            $alias,
        );

        if (null !== $filter->storageMinGb) {
            $queryBuilder->andWhere($totalStorage('fdmin').' >= :storageMin')->setParameter('storageMin', $filter->storageMinGb);
        }
        if (null !== $filter->storageMaxGb) {
            $queryBuilder->andWhere($totalStorage('fdmax').' <= :storageMax')->setParameter('storageMax', $filter->storageMaxGb);
        }

        if ([] !== $filter->ramValues) {
            $queryBuilder->andWhere('s.ram_capacity IN (:ramValues)')->setParameter('ramValues', $filter->ramValues);
        }

        if ([] !== $filter->diskTypes) {
            $queryBuilder
                ->andWhere('EXISTS (SELECT fdt.id FROM App\Entity\ServerDisk fdt JOIN fdt.disk fdisk WHERE fdt.server = s AND fdisk.name IN (:diskTypes))')
                ->setParameter('diskTypes', $filter->diskTypes);
        }

        if (null !== $filter->datacenterId) {
            $queryBuilder->andWhere('s.datacenter = :datacenter')->setParameter('datacenter', $filter->datacenterId);
        }
    }
}