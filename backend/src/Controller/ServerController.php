<?php

namespace App\Controller;

use App\Entity\Server;
use App\Import\ServerImporterInterface;
use App\Repository\ServerRepository;
use App\Server\ServerFilter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/servers')]
class ServerController extends AbstractController
{
    private const PAGE_SIZES = [10, 20, 50, 100];
    private const DEFAULT_PAGE_SIZE = 20;

    public function __construct(
        private readonly ServerRepository $servers,
        private readonly ServerImporterInterface $importer,
    ) {
    }

    #[Route('/{id}', name: 'api_servers_list', requirements: ['id' => '\d+'], defaults: ['id' => null], methods: ['GET'])]
    public function list(Request $request, ?int $id = null): JsonResponse
    {
        if (null !== $id) {
            $server = $this->servers->findOneWithRelations($id);

            if (!$server instanceof Server) {
                return $this->error('not_found', 'Server not found.', Response::HTTP_NOT_FOUND);
            }

            return new JsonResponse($this->present($server));
        }

        $page = max(1, (int) $request->query->get('page', 1));
        $pageSize = $this->pageSize($request);

        $result = $this->servers->findPage(ServerFilter::fromRequest($request), $page, $pageSize);
        $total = $result['total'];

        return new JsonResponse([
            'data' => array_map(fn (Server $server): array => $this->present($server), $result['items']),
            'pagination' => [
                'page' => $page,
                'pageSize' => $pageSize,
                'total' => $total,
                'totalPages' => $total > 0 ? (int) ceil($total / $pageSize) : 0,
            ],
        ]);
    }

    #[Route('/count', name: 'api_servers_count', methods: ['GET'])]
    public function count(): JsonResponse
    {
        return new JsonResponse(['count' => $this->servers->count([])]);
    }

    #[Route('/{id}', name: 'api_servers_delete', requirements: ['id' => '\d+'], defaults: ['id' => null], methods: ['DELETE'])]
    public function delete(?int $id = null): JsonResponse
    {
        if (null === $id) {
            return new JsonResponse(['deleted' => $this->servers->deleteAll()]);
        }

        if (!$this->servers->deleteById($id)) {
            return $this->error('not_found', 'Server not found.', Response::HTTP_NOT_FOUND);
        }

        return new JsonResponse(['deleted' => 1]);
    }

    #[Route('/import', name: 'api_servers_import', methods: ['POST'])]
    public function import(Request $request): JsonResponse
    {
        $file = $request->files->get('file');

        if (!$file instanceof UploadedFile) {
            return $this->error('invalid_request', 'An Excel file is required.', Response::HTTP_BAD_REQUEST);
        }

        if ('xlsx' !== strtolower($file->getClientOriginalExtension())) {
            return $this->error('invalid_request', 'Only .xlsx files are supported.', Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $result = $this->importer->import($file->getPathname());
        } catch (\Throwable $exception) {
            return $this->error(
                'import_failed',
                sprintf('The file could not be read: %s', $exception->getMessage()),
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        return new JsonResponse($result->toArray());
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Server $server): array
    {
        $disks = [];
        $totalStorage = 0;

        foreach ($server->getDisks() as $serverDisk) {
            $totalStorage += $serverDisk->getQuantity() * $serverDisk->getCapacity();
            $disks[] = [
                'quantity' => $serverDisk->getQuantity(),
                'capacityGb' => $serverDisk->getCapacity(),
                'type' => $serverDisk->getDisk()->getName(),
            ];
        }

        $model = $server->getModel();
        $datacenter = $server->getDatacenter();

        return [
            'id' => $server->getId(),
            'model' => [
                'manufacturer' => $model->getManufacturer()->getName(),
                'name' => $model->getName(),
                'code' => $model->getCode(),
            ],
            'ram' => [
                'capacityGb' => $server->getRamCapacity(),
                'type' => $server->getRam()->getName(),
            ],
            'storage' => [
                'totalGb' => $totalStorage,
                'disks' => $disks,
            ],
            'datacenter' => [
                'id' => $datacenter->getId(),
                'code' => $datacenter->getCode(),
                'city' => [
                    'code' => $datacenter->getCity()->getCode(),
                    'name' => $datacenter->getCity()->getName(),
                ],
            ],
            'price' => $server->getPrice(),
            'currency' => [
                'symbol' => $server->getCurrency()->getSymbol(),
                'iso' => $server->getCurrency()->getISO4217(),
            ],
        ];
    }

    private function pageSize(Request $request): int
    {
        $pageSize = (int) $request->query->get('pageSize', self::DEFAULT_PAGE_SIZE);

        return in_array($pageSize, self::PAGE_SIZES, true) ? $pageSize : self::DEFAULT_PAGE_SIZE;
    }

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return new JsonResponse([
            'error' => $code,
            'message' => $message,
        ], $status);
    }
}