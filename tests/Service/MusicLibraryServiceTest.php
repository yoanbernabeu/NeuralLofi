<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\MusicLibraryService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

class MusicLibraryServiceTest extends TestCase
{
    private MockObject&HttpClientInterface $httpClient;
    private string $musicDirectory;
    private MusicLibraryService $service;

    protected function setUp(): void
    {
        $this->httpClient = $this->createMock(HttpClientInterface::class);
        $this->musicDirectory = sys_get_temp_dir() . '/test-music-' . uniqid();

        $this->service = new MusicLibraryService(
            $this->musicDirectory,
            $this->httpClient
        );
    }

    protected function tearDown(): void
    {
        // Nettoyer les fichiers de test
        if (is_dir($this->musicDirectory)) {
            $files = glob($this->musicDirectory . '/*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
            rmdir($this->musicDirectory);
        }
    }

    // =====================================================
    // Tests pour parseFilename()
    // =====================================================

    public function testParseFilenameWithValidFormat(): void
    {
        $result = $this->service->parseFilename('abc123_classic_v1.mp3');

        $this->assertNotNull($result);
        $this->assertEquals([
            'taskId' => 'abc123',
            'style' => 'classic',
            'styleDisplay' => 'Classic Lo-Fi',
            'version' => 'v1',
        ], $result);
    }

    public function testParseFilenameWithUUID(): void
    {
        $result = $this->service->parseFilename('812a6f83-e563-43c7-9c33-52ca27007f16_african_v2.mp3');

        $this->assertNotNull($result);
        $this->assertEquals('812a6f83-e563-43c7-9c33-52ca27007f16', $result['taskId']);
        $this->assertEquals('african', $result['style']);
        $this->assertEquals('African Lo-Fi', $result['styleDisplay']);
        $this->assertEquals('v2', $result['version']);
    }

    public function testParseFilenameWithIndianStyle(): void
    {
        $result = $this->service->parseFilename('task123_indian_v1.mp3');

        $this->assertNotNull($result);
        $this->assertEquals('Indian Lo-Fi', $result['styleDisplay']);
    }

    public function testParseFilenameWithAsianStyle(): void
    {
        $result = $this->service->parseFilename('task123_asian_v1.mp3');

        $this->assertNotNull($result);
        $this->assertEquals('Asian Lo-Fi', $result['styleDisplay']);
    }

    public function testParseFilenameWithLatinoStyle(): void
    {
        $result = $this->service->parseFilename('task123_latino_v2.mp3');

        $this->assertNotNull($result);
        $this->assertEquals('Latino Lo-Fi', $result['styleDisplay']);
    }

    public function testParseFilenameWithUnknownStyleUsesFallback(): void
    {
        $result = $this->service->parseFilename('task123_jazz_v1.mp3');

        $this->assertNotNull($result);
        $this->assertEquals('jazz', $result['style']);
        $this->assertEquals('Jazz', $result['styleDisplay']); // ucfirst fallback
    }

    public function testParseFilenameReturnsNullForInvalidFormat(): void
    {
        $this->assertNull($this->service->parseFilename('invalid-filename.mp3'));
        $this->assertNull($this->service->parseFilename('task_style.mp3'));
        $this->assertNull($this->service->parseFilename('task_style_v3.mp3')); // v3 n'existe pas
        $this->assertNull($this->service->parseFilename('task_STYLE_v1.mp3')); // majuscules
        $this->assertNull($this->service->parseFilename('task_style_v1.wav')); // mauvaise extension
        $this->assertNull($this->service->parseFilename('')); // vide
    }

    public function testParseFilenameReturnsNullForNonMp3Files(): void
    {
        $this->assertNull($this->service->parseFilename('task_classic_v1.wav'));
        $this->assertNull($this->service->parseFilename('task_classic_v1.ogg'));
        $this->assertNull($this->service->parseFilename('task_classic_v1'));
    }

    // =====================================================
    // Tests pour getAll()
    // =====================================================

    public function testGetAllReturnsEmptyArrayWhenDirectoryDoesNotExist(): void
    {
        // Le répertoire n'existe pas encore
        $result = $this->service->getAll();

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testGetAllReturnsEmptyArrayWhenDirectoryIsEmpty(): void
    {
        mkdir($this->musicDirectory, 0755, true);

        $result = $this->service->getAll();

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testGetAllReturnsMp3FilesWithMetadata(): void
    {
        mkdir($this->musicDirectory, 0755, true);

        // Créer des fichiers de test
        $filename = 'abc123-def456_classic_v1.mp3';
        $filepath = $this->musicDirectory . '/' . $filename;
        file_put_contents($filepath, str_repeat('x', 1024)); // 1KB de contenu

        $result = $this->service->getAll();

        $this->assertCount(1, $result);
        $this->assertEquals($filename, $result[0]['filename']);
        $this->assertEquals('/generated/music/' . $filename, $result[0]['url']);
        $this->assertEquals('abc123-def456', $result[0]['taskId']);
        $this->assertEquals('classic', $result[0]['style']);
        $this->assertEquals('Classic Lo-Fi', $result[0]['styleDisplay']);
        $this->assertEquals('v1', $result[0]['version']);
        $this->assertStringContainsString('KB', $result[0]['size']);
        $this->assertMatchesRegularExpression('/\d{4}-\d{2}-\d{2} \d{2}:\d{2}/', $result[0]['date']);
        $this->assertStringContainsString('Classic Lo-Fi', $result[0]['title']);
        $this->assertStringContainsString('#abc1', $result[0]['title']);
    }

    public function testGetAllIgnoresInvalidFilenames(): void
    {
        mkdir($this->musicDirectory, 0755, true);

        // Créer un fichier valide et un invalide
        file_put_contents($this->musicDirectory . '/valid123_classic_v1.mp3', 'content');
        file_put_contents($this->musicDirectory . '/invalid-file.mp3', 'content');
        file_put_contents($this->musicDirectory . '/readme.txt', 'content');

        $result = $this->service->getAll();

        $this->assertCount(1, $result);
        $this->assertEquals('valid123_classic_v1.mp3', $result[0]['filename']);
    }

    public function testGetAllReturnsMultipleFilesOrderedByDate(): void
    {
        mkdir($this->musicDirectory, 0755, true);

        // Créer les fichiers avec un léger délai pour avoir des dates différentes
        file_put_contents($this->musicDirectory . '/old123_classic_v1.mp3', 'old');
        sleep(1);
        file_put_contents($this->musicDirectory . '/new456_indian_v2.mp3', 'new');

        $result = $this->service->getAll();

        $this->assertCount(2, $result);
        // Le plus récent devrait être en premier (reverseSorting)
        $this->assertEquals('new456_indian_v2.mp3', $result[0]['filename']);
        $this->assertEquals('old123_classic_v1.mp3', $result[1]['filename']);
    }

    public function testGetAllFormatsLargeFileSizeInMB(): void
    {
        mkdir($this->musicDirectory, 0755, true);

        // Créer un fichier de plus d'1 MB
        $filename = 'large123_classic_v1.mp3';
        file_put_contents($this->musicDirectory . '/' . $filename, str_repeat('x', 1048576 + 512000)); // ~1.5 MB

        $result = $this->service->getAll();

        $this->assertCount(1, $result);
        $this->assertStringContainsString('MB', $result[0]['size']);
    }

    public function testGetAllFormatsSmallFileSizeInBytes(): void
    {
        mkdir($this->musicDirectory, 0755, true);

        // Créer un petit fichier (< 1KB)
        $filename = 'small123_classic_v1.mp3';
        file_put_contents($this->musicDirectory . '/' . $filename, str_repeat('x', 500));

        $result = $this->service->getAll();

        $this->assertCount(1, $result);
        $this->assertStringContainsString('B', $result[0]['size']);
        $this->assertStringNotContainsString('KB', $result[0]['size']);
    }

    // =====================================================
    // Tests pour saveGeneratedFiles()
    // =====================================================

    public function testSaveGeneratedFilesDownloadsAndSavesFiles(): void
    {
        mkdir($this->musicDirectory, 0755, true);

        $taskId = 'task-abc-123';
        $style = 'classic';
        $urls = [
            'https://example.com/audio1.mp3',
            'https://example.com/audio2.mp3',
        ];

        // Mock des réponses HTTP
        $response1 = $this->createMock(ResponseInterface::class);
        $response1->method('getContent')->willReturn('audio content 1');

        $response2 = $this->createMock(ResponseInterface::class);
        $response2->method('getContent')->willReturn('audio content 2');

        $this->httpClient
            ->expects($this->exactly(2))
            ->method('request')
            ->willReturnMap([
                ['GET', $urls[0], [], $response1],
                ['GET', $urls[1], [], $response2],
            ]);

        $result = $this->service->saveGeneratedFiles($taskId, $style, $urls);

        // Vérifier le retour
        $this->assertCount(2, $result);
        $this->assertEquals([
            ['url' => '/generated/music/task-abc-123_classic_v1.mp3', 'version' => 1],
            ['url' => '/generated/music/task-abc-123_classic_v2.mp3', 'version' => 2],
        ], $result);

        // Vérifier que les fichiers ont été créés
        $this->assertFileExists($this->musicDirectory . '/task-abc-123_classic_v1.mp3');
        $this->assertFileExists($this->musicDirectory . '/task-abc-123_classic_v2.mp3');

        // Vérifier le contenu
        $this->assertEquals('audio content 1', file_get_contents($this->musicDirectory . '/task-abc-123_classic_v1.mp3'));
        $this->assertEquals('audio content 2', file_get_contents($this->musicDirectory . '/task-abc-123_classic_v2.mp3'));
    }

    public function testSaveGeneratedFilesWithSingleUrl(): void
    {
        mkdir($this->musicDirectory, 0755, true);

        $taskId = 'single-task';
        $style = 'indian';
        $urls = ['https://example.com/only-audio.mp3'];

        $response = $this->createMock(ResponseInterface::class);
        $response->method('getContent')->willReturn('single audio content');

        $this->httpClient
            ->expects($this->once())
            ->method('request')
            ->with('GET', $urls[0])
            ->willReturn($response);

        $result = $this->service->saveGeneratedFiles($taskId, $style, $urls);

        $this->assertCount(1, $result);
        $this->assertEquals('/generated/music/single-task_indian_v1.mp3', $result[0]['url']);
        $this->assertEquals(1, $result[0]['version']);

        $this->assertFileExists($this->musicDirectory . '/single-task_indian_v1.mp3');
    }

    public function testSaveGeneratedFilesReturnsEmptyArrayForEmptyUrls(): void
    {
        mkdir($this->musicDirectory, 0755, true);

        $this->httpClient
            ->expects($this->never())
            ->method('request');

        $result = $this->service->saveGeneratedFiles('task-id', 'classic', []);

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testSaveGeneratedFilesUsesCorrectFilenameFormat(): void
    {
        mkdir($this->musicDirectory, 0755, true);

        $taskId = 'uuid-with-dashes-123';
        $style = 'latino';
        $urls = ['https://example.com/audio.mp3'];

        $response = $this->createMock(ResponseInterface::class);
        $response->method('getContent')->willReturn('content');

        $this->httpClient
            ->method('request')
            ->willReturn($response);

        $result = $this->service->saveGeneratedFiles($taskId, $style, $urls);

        $expectedFilename = 'uuid-with-dashes-123_latino_v1.mp3';
        $this->assertFileExists($this->musicDirectory . '/' . $expectedFilename);
    }
}

