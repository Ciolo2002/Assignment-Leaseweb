<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Controller\ServerController;
use App\Import\ImportResult;
use App\Import\ServerImporterInterface;
use App\Repository\ServerRepository;
use App\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class ServerControllerTest extends TestCase
{
    /** @var string[] */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }

        $this->tempFiles = [];
    }

    public function testListOneReturnsTheFullServerRepresentation(): void
    {
        $servers = $this->createMock(ServerRepository::class);
        $servers->method('findOneWithRelations')->with(1)->willReturn(Fixtures::server(1));

        $response = $this->controller($servers)->list(Request::create('/api/servers/1'), 1);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame([
            'id' => 1,
            'model' => ['manufacturer' => 'Dell', 'name' => 'PowerEdge', 'code' => 'R210'],
            'ram' => ['capacityGb' => 16, 'type' => 'DDR3'],
            'storage' => [
                'totalGb' => 4000,
                'disks' => [
                    ['quantity' => 2, 'capacityGb' => 2000, 'type' => 'SATA2'],
                ],
            ],
            'datacenter' => [
                'id' => 10,
                'code' => 1,
                'city' => ['code' => 'AMS', 'name' => 'Amsterdam'],
            ],
            'price' => '89.99',
            'currency' => ['symbol' => '€', 'iso' => 'EUR'],
        ], $this->json($response));
    }

    public function testListOneReturnsNotFoundForAnUnknownServer(): void
    {
        $servers = $this->createMock(ServerRepository::class);
        $servers->method('findOneWithRelations')->with(999)->willReturn(null);

        $response = $this->controller($servers)->list(Request::create('/api/servers/999'), 999);

        self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
        self::assertSame('not_found', $this->json($response)['error']);
    }

    public function testListReturnsAPaginatedEnvelope(): void
    {
        $servers = $this->createMock(ServerRepository::class);
        $servers->method('findPage')->willReturn(['items' => [Fixtures::server(1)], 'total' => 1]);

        $response = $this->controller($servers)->list(Request::create('/api/servers'));
        $body = $this->json($response);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertCount(1, $body['data']);
        self::assertSame(1, $body['data'][0]['id']);
        self::assertSame(
            ['page' => 1, 'pageSize' => 20, 'total' => 1, 'totalPages' => 1],
            $body['pagination'],
        );
    }

    public function testListComputesPaginationFromTheQueryString(): void
    {
        $servers = $this->createMock(ServerRepository::class);
        $servers->method('findPage')->willReturn(['items' => [], 'total' => 101]);

        $response = $this->controller($servers)->list(Request::create('/api/servers', 'GET', ['page' => 2, 'pageSize' => 50]));

        self::assertSame(
            ['page' => 2, 'pageSize' => 50, 'total' => 101, 'totalPages' => 3],
            $this->json($response)['pagination'],
        );
    }

    public function testListFallsBackToTheDefaultPageSizeForAnUnsupportedValue(): void
    {
        $servers = $this->createMock(ServerRepository::class);
        $servers->method('findPage')->willReturn(['items' => [], 'total' => 0]);

        $response = $this->controller($servers)->list(Request::create('/api/servers', 'GET', ['pageSize' => 999]));
        $pagination = $this->json($response)['pagination'];

        self::assertSame(20, $pagination['pageSize']);
        self::assertSame(0, $pagination['totalPages']);
    }

    public function testCountReturnsTheTotalNumberOfServers(): void
    {
        $servers = $this->createMock(ServerRepository::class);
        $servers->method('count')->with([])->willReturn(7);

        $response = $this->controller($servers)->count();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame(['count' => 7], $this->json($response));
    }

    public function testDeleteAllRemovesEveryServer(): void
    {
        $servers = $this->createMock(ServerRepository::class);
        $servers->method('deleteAll')->willReturn(3);

        $response = $this->controller($servers)->delete();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame(['deleted' => 3], $this->json($response));
    }

    public function testDeleteOneRemovesASingleServer(): void
    {
        $servers = $this->createMock(ServerRepository::class);
        $servers->method('deleteById')->with(5)->willReturn(true);

        $response = $this->controller($servers)->delete(5);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame(['deleted' => 1], $this->json($response));
    }

    public function testDeleteOneReturnsNotFoundForAnUnknownServer(): void
    {
        $servers = $this->createMock(ServerRepository::class);
        $servers->method('deleteById')->with(999)->willReturn(false);

        $response = $this->controller($servers)->delete(999);

        self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
        self::assertSame('not_found', $this->json($response)['error']);
    }

    public function testImportRejectsARequestWithoutAFile(): void
    {
        $importer = $this->createMock(ServerImporterInterface::class);
        $importer->expects(self::never())->method('import');

        $response = $this->controller($this->createMock(ServerRepository::class), $importer)
            ->import(Request::create('/api/servers/import', 'POST'));

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        self::assertSame('invalid_request', $this->json($response)['error']);
    }

    public function testImportRejectsANonXlsxFile(): void
    {
        $importer = $this->createMock(ServerImporterInterface::class);
        $importer->expects(self::never())->method('import');

        $request = Request::create('/api/servers/import', 'POST', [], [], ['file' => $this->uploadedFile('servers.txt')]);
        $response = $this->controller($this->createMock(ServerRepository::class), $importer)->import($request);

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        self::assertSame('invalid_request', $this->json($response)['error']);
    }

    public function testImportReturnsTheImportSummaryOnSuccess(): void
    {
        $result = new ImportResult();
        $result->recordImported();
        $result->recordImported();
        $result->recordError(4, 'unknown currency "£".');

        $importer = $this->createMock(ServerImporterInterface::class);
        $importer->expects(self::once())->method('import')->willReturn($result);

        $request = Request::create('/api/servers/import', 'POST', [], [], ['file' => $this->uploadedFile('servers.xlsx')]);
        $response = $this->controller($this->createMock(ServerRepository::class), $importer)->import($request);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame([
            'imported' => 2,
            'skipped' => 1,
            'errors' => ['Row 4: unknown currency "£".'],
        ], $this->json($response));
    }

    public function testImportReportsAnUnreadableFile(): void
    {
        $importer = $this->createMock(ServerImporterInterface::class);
        $importer->method('import')->willThrowException(new \RuntimeException('not a zip archive'));

        $request = Request::create('/api/servers/import', 'POST', [], [], ['file' => $this->uploadedFile('servers.xlsx')]);
        $response = $this->controller($this->createMock(ServerRepository::class), $importer)->import($request);

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        self::assertSame('import_failed', $this->json($response)['error']);
    }

    private function controller(ServerRepository $servers, ?ServerImporterInterface $importer = null): ServerController
    {
        return new ServerController($servers, $importer ?? $this->createMock(ServerImporterInterface::class));
    }

    private function uploadedFile(string $originalName): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'server_import_');
        file_put_contents($path, 'placeholder');
        $this->tempFiles[] = $path;

        return new UploadedFile($path, $originalName, null, null, true);
    }

    private function json(Response $response): mixed
    {
        return json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
    }
}