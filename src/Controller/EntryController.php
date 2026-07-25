<?php

namespace App\Controller;

use App\Dto\CreateEntryRequest;
use App\Dto\UpdateEntryRequest;
use App\Enum\EntryStatus;
use App\Service\EntryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/v1/entries')]
final class EntryController extends AbstractController
{
    public function __construct(
        private readonly EntryService $entries,
    ) {
    }

    #[Route('', name: 'entries_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $statusParam = $request->query->get('status');
        $status = null;
        if ($statusParam !== null && $statusParam !== '') {
            $status = EntryStatus::tryFrom((string) $statusParam);
            if ($status === null) {
                throw new BadRequestHttpException('Invalid status. Use draft, published, or archived.');
            }
        }

        $query = $request->query->getString('q') ?: null;
        $tag = $request->query->getString('tag') ?: null;

        return $this->json($this->entries->list($status, $query, $tag));
    }

    #[Route('/{id}', name: 'entries_get', methods: ['GET'])]
    public function get(string $id): JsonResponse
    {
        return $this->json($this->entries->get($id));
    }

    #[Route('', name: 'entries_create', methods: ['POST'])]
    public function create(
        #[MapRequestPayload(acceptFormat: 'json')] CreateEntryRequest $payload,
    ): JsonResponse {
        $entry = $this->entries->create($payload);

        return $this->json($entry, Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'entries_update', methods: ['PATCH'])]
    public function update(
        string $id,
        #[MapRequestPayload(acceptFormat: 'json')] UpdateEntryRequest $payload,
    ): JsonResponse {
        return $this->json($this->entries->update($id, $payload));
    }

    #[Route('/{id}', name: 'entries_delete', methods: ['DELETE'])]
    public function delete(string $id): Response
    {
        $this->entries->delete($id);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    #[Route('/{id}/publish', name: 'entries_publish', methods: ['POST'])]
    public function publish(string $id): JsonResponse
    {
        return $this->json($this->entries->publish($id));
    }

    #[Route('/{id}/archive', name: 'entries_archive', methods: ['POST'])]
    public function archive(string $id): JsonResponse
    {
        return $this->json($this->entries->archive($id));
    }
}
