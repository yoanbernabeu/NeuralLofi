<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\MusicGeneratorService;
use App\Service\MusicLibraryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final class ApiController extends AbstractController
{
    public function __construct(
        private readonly MusicGeneratorService $musicGenerator,
        private readonly MusicLibraryService $musicLibrary,
    ) {
    }

    #[Route('/generate', name: 'api_generate', methods: ['POST'])]
    public function generate(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $style = $data['style'] ?? 'classic';
        $textures = $data['sounds'] ?? [];

        try {
            $result = $this->musicGenerator->generate($style, $textures);

            return $this->json($result);
        } catch (\Exception $e) {
            return $this->json([
                'error' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/status/{taskId}', name: 'api_status', methods: ['GET'])]
    public function status(string $taskId, Request $request): JsonResponse
    {
        $style = $request->query->get('style', 'classic');

        $result = $this->musicGenerator->getStatus($taskId, $style);

        return $this->json($result);
    }

    #[Route('/library', name: 'api_library', methods: ['GET'])]
    public function library(): JsonResponse
    {
        $tracks = $this->musicLibrary->getAll();

        return $this->json($tracks);
    }
}

