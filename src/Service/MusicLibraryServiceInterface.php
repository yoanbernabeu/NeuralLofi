<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Interface pour le service de gestion de la bibliothèque musicale.
 */
interface MusicLibraryServiceInterface
{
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
    public function getAll(): array;

    /**
     * Parse le nom de fichier pour extraire les métadonnées.
     * Format attendu: {taskId}_{style}_v{version}.mp3
     *
     * @return array{taskId: string, style: string, styleDisplay: string, version: string}|null
     */
    public function parseFilename(string $filename): ?array;

    /**
     * Télécharge les fichiers MP3 depuis les URLs MusicGPT et les sauvegarde localement.
     *
     * @param array<int, string> $urls
     * @return array<int, array{url: string, version: int}>
     */
    public function saveGeneratedFiles(string $taskId, string $style, array $urls): array;
}

