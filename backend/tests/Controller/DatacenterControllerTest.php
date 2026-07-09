<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Controller\DatacenterController;
use App\Repository\DatacenterRepository;
use App\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

final class DatacenterControllerTest extends TestCase
{
    public function testListReturnsDatacentersWithAHumanReadableLabel(): void
    {
        $datacenters = $this->createMock(DatacenterRepository::class);
        $datacenters->method('findAllOrdered')->willReturn([
            Fixtures::datacenter(10, 'AMS', 'Amsterdam', 1),
            Fixtures::datacenter(11, 'FRA', 'Frankfurt', 12),
        ]);

        $response = (new DatacenterController($datacenters))->list();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame([
            ['id' => 10, 'label' => 'Amsterdam AMS-01'],
            ['id' => 11, 'label' => 'Frankfurt FRA-12'],
        ], $this->json($response));
    }

    public function testListReturnsAnEmptyArrayWhenThereAreNoDatacenters(): void
    {
        $datacenters = $this->createMock(DatacenterRepository::class);
        $datacenters->method('findAllOrdered')->willReturn([]);

        $response = (new DatacenterController($datacenters))->list();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame([], $this->json($response));
    }

    private function json(Response $response): mixed
    {
        return json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
