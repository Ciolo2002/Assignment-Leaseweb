<?php

namespace App\Repository;

use App\Entity\Server;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
}
