<?php

namespace App\Controller;

use App\Import\ServerImporter;
use App\Repository\ServerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/servers')]
class ServerController extends AbstractController
{
    public function __construct(
        private readonly ServerRepository $servers,
        private readonly ServerImporter $importer,
    ) {
    }

    #[Route('/count', name: 'api_servers_count', methods: ['GET'])]
    public function count(): JsonResponse
    {
        return new JsonResponse(['count' => $this->servers->count([])]);
    }

    #[Route('', name: 'api_servers_delete_all', methods: ['DELETE'])]
    public function deleteAll(): JsonResponse
    {
        return new JsonResponse(['deleted' => $this->servers->deleteAll()]);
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

    private function error(string $code, string $message, int $status): JsonResponse
    {
        return new JsonResponse([
            'error' => $code,
            'message' => $message,
        ], $status);
    }
}
