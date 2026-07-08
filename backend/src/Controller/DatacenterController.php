<?php

namespace App\Controller;

use App\Entity\Datacenter;
use App\Repository\DatacenterRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class DatacenterController extends AbstractController
{
    public function __construct(private readonly DatacenterRepository $datacenters)
    {
    }

    #[Route('/api/datacenters', name: 'api_datacenters', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $items = array_map(
            static fn (Datacenter $datacenter): array => [
                'id' => $datacenter->getId(),
                'label' => sprintf(
                    '%s %s-%02d',
                    $datacenter->getCity()->getName(),
                    $datacenter->getCity()->getCode(),
                    $datacenter->getCode(),
                ),
            ],
            $this->datacenters->findAllOrdered(),
        );

        return new JsonResponse($items);
    }
}
