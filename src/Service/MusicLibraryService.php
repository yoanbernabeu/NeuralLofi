<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\Finder\Finder;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class MusicLibraryService implements MusicLibraryServiceInterface
{
    private const STYLE_MAP = [
        'classic' => 'Classic Lo-Fi',
        'indian' => 'Indian Lo-Fi',
        'african' => 'African Lo-Fi',
        'asian' => 'Asian Lo-Fi',
        'latino' => 'Latino Lo-Fi',
    ];

    public function __construct(
        private readonly string $musicDirectory,
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    /**
     * Scan le dossier music et retourne toutes les métadonnées des fichiers MP3.
     *
     * @return array<int, array{
     *     filename: string,
     *     url: string,
     *     taskId: string,
     *     style: string,
     *     styleDisplay: string,
     *     version: string,
     *     date: string,
     *     size: string,
     *     title: string
     * }>
     */
    public function getAll(): array
    {
        $tracks = [];

        if (!is_dir($this->musicDirectory)) {
            return $tracks;
        }

        $finder = new Finder();
        $finder->files()->in($this->musicDirectory)->name('*.mp3')->sortByModifiedTime()->reverseSorting();

        foreach ($finder as $file) {
            $metadata = $this->parseFilename($file->getFilename());

            if ($metadata === null) {
                continue;
            }

            $tracks[] = [
                'filename' => $file->getFilename(),
                'url' => '/generated/music/' . $file->getFilename(),
                'taskId' => $metadata['taskId'],
                'style' => $metadata['style'],
                'styleDisplay' => $metadata['styleDisplay'],
                'version' => $metadata['version'],
                'date' => date('Y-m-d H:i', $file->getMTime()),
                'size' => $this->formatFileSize($file->getSize()),
                'title' => $metadata['styleDisplay'] . ' #' . substr($metadata['taskId'], 0, 4) . ' (' . $metadata['version'] . ')',
            ];
        }

        return $tracks;
    }

    /**
     * Parse le nom de fichier pour extraire les métadonnées.
     * Format attendu: {taskId}_{style}_v{version}.mp3
     *
     * @return array{taskId: string, style: string, styleDisplay: string, version: string}|null
     */
    public function parseFilename(string $filename): ?array
    {
        // Pattern: {taskId}_{style}_v{version}.mp3
        // taskId peut être un UUID avec des tirets (ex: 812a6f83-e563-43c7-9c33-52ca27007f16)
        if (!preg_match('/^([a-zA-Z0-9-]+)_([a-z]+)_(v[12])\.mp3$/', $filename, $matches)) {
            return null;
        }

        $taskId = $matches[1];
        $style = $matches[2];
        $version = $matches[3];

        return [
            'taskId' => $taskId,
            'style' => $style,
            'styleDisplay' => self::STYLE_MAP[$style] ?? ucfirst($style),
            'version' => $version,
        ];
    }

    /**
     * Télécharge les fichiers MP3 depuis les URLs MusicGPT et les sauvegarde localement.
     *
     * @param array<int, string> $urls
     */
    public function saveGeneratedFiles(string $taskId, string $style, array $urls): array
    {
        $savedFiles = [];

        foreach ($urls as $index => $url) {
            $version = $index + 1;
            $filename = sprintf('%s_%s_v%d.mp3', $taskId, $style, $version);
            $filepath = $this->musicDirectory . '/' . $filename;

            $response = $this->httpClient->request('GET', $url);
            $content = $response->getContent();

            file_put_contents($filepath, $content);

            $savedFiles[] = [
                'url' => '/generated/music/' . $filename,
                'version' => $version,
            ];
        }

        return $savedFiles;
    }

    private function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return $bytes . ' B';
    }
}

