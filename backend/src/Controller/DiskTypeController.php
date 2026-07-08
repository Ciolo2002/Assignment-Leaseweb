<?php

namespace App\Controller;

use App\Repository\DiskRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class DiskTypeController extends AbstractController
{
    public function __construct(private readonly DiskRepository $disks)
    {
    }

    #[Route('/api/disk-types', name: 'api_disk_types', methods: ['GET'])]
    public function list(): JsonResponse
    {
        return new JsonResponse($this->disks->findAllNames());
    }
}
