<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Controller\DiskTypeController;
use App\Repository\DiskRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;

final class DiskTypeControllerTest extends TestCase
{
    public function testListReturnsTheDiskTypeNames(): void
    {
        $disks = $this->createMock(DiskRepository::class);
        $disks->method('findAllNames')->willReturn(['SATA', 'SSD']);

        $response = (new DiskTypeController($disks))->list();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame(['SATA', 'SSD'], $this->json($response));
    }

    public function testListReturnsAnEmptyArrayWhenThereAreNoDiskTypes(): void
    {
        $disks = $this->createMock(DiskRepository::class);
        $disks->method('findAllNames')->willReturn([]);

        $response = (new DiskTypeController($disks))->list();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame([], $this->json($response));
    }

    private function json(Response $response): mixed
    {
        return json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}
