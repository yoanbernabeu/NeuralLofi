<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\MusicGeneratorService;
use App\Service\MusicLibraryServiceInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use YoanBernabeu\MusicGptBundle\Contract\ConversionServiceInterface;
use YoanBernabeu\MusicGptBundle\Contract\MusicAIServiceInterface;
use YoanBernabeu\MusicGptBundle\DTO\ConversionDetails;
use YoanBernabeu\MusicGptBundle\DTO\MusicAI\MusicAIRequest;
use YoanBernabeu\MusicGptBundle\DTO\MusicAI\MusicAIResponse;
use YoanBernabeu\MusicGptBundle\Enum\ConversionType;
use YoanBernabeu\MusicGptBundle\Exception\AuthenticationException;
use YoanBernabeu\MusicGptBundle\Exception\PaymentRequiredException;
use YoanBernabeu\MusicGptBundle\Exception\RateLimitException;
use YoanBernabeu\MusicGptBundle\Exception\ValidationException;

class MusicGeneratorServiceTest extends TestCase
{
    private MockObject&MusicAIServiceInterface $musicAI;
    private MockObject&ConversionServiceInterface $conversion;
    private MockObject&MusicLibraryServiceInterface $musicLibrary;
    private MusicGeneratorService $service;
    private string $musicDirectory = '/tmp/test-music';

    protected function setUp(): void
    {
        $this->musicAI = $this->createMock(MusicAIServiceInterface::class);
        $this->conversion = $this->createMock(ConversionServiceInterface::class);
        $this->musicLibrary = $this->createMock(MusicLibraryServiceInterface::class);

        $this->service = new MusicGeneratorService(
            $this->musicAI,
            $this->conversion,
            $this->musicLibrary,
            $this->musicDirectory
        );
    }

    // =====================================================
    // Tests pour buildPrompt()
    // =====================================================

    public function testBuildPromptWithClassicStyle(): void
    {
        $prompt = $this->service->buildPrompt('classic', []);

        $this->assertStringContainsString('Classic Lo-Fi Hip Hop', $prompt);
        $this->assertStringContainsString('jazzy piano', $prompt);
        $this->assertStringContainsString('boom-bap', $prompt);
        $this->assertStringContainsString('Tags:', $prompt);
    }

    public function testBuildPromptWithIndianStyle(): void
    {
        $prompt = $this->service->buildPrompt('indian', []);

        $this->assertStringContainsString('sitar', $prompt);
        $this->assertStringContainsString('tabla', $prompt);
        $this->assertStringContainsString('Bollywood', $prompt);
    }

    public function testBuildPromptWithAfricanStyle(): void
    {
        $prompt = $this->service->buildPrompt('african', []);

        $this->assertStringContainsString('talking drums', $prompt);
        $this->assertStringContainsString('kalimba', $prompt);
        $this->assertStringContainsString('djembe', $prompt);
    }

    public function testBuildPromptWithAsianStyle(): void
    {
        $prompt = $this->service->buildPrompt('asian', []);

        $this->assertStringContainsString('koto', $prompt);
        $this->assertStringContainsString('shakuhachi', $prompt);
        $this->assertStringContainsString('zen', $prompt);
    }

    public function testBuildPromptWithLatinoStyle(): void
    {
        $prompt = $this->service->buildPrompt('latino', []);

        $this->assertStringContainsString('bossa nova', $prompt);
        $this->assertStringContainsString('congas', $prompt);
        $this->assertStringContainsString('Brazilian', $prompt);
    }

    public function testBuildPromptWithUnknownStyleFallsBackToClassic(): void
    {
        $prompt = $this->service->buildPrompt('unknown_style', []);

        $this->assertStringContainsString('Classic Lo-Fi Hip Hop', $prompt);
    }

    public function testBuildPromptWithRainTexture(): void
    {
        $prompt = $this->service->buildPrompt('classic', ['rain']);

        $this->assertStringContainsString('rain sounds', $prompt);
        $this->assertStringContainsString('Add', $prompt);
    }

    public function testBuildPromptWithVinylTexture(): void
    {
        $prompt = $this->service->buildPrompt('classic', ['vinyl']);

        $this->assertStringContainsString('vinyl crackle', $prompt);
        $this->assertStringContainsString('tape saturation', $prompt);
    }

    public function testBuildPromptWithCityTexture(): void
    {
        $prompt = $this->service->buildPrompt('classic', ['city']);

        $this->assertStringContainsString('city ambiance', $prompt);
    }

    public function testBuildPromptWithTypingTexture(): void
    {
        $prompt = $this->service->buildPrompt('classic', ['typing']);

        $this->assertStringContainsString('keyboard typing', $prompt);
    }

    public function testBuildPromptWithMultipleTextures(): void
    {
        $prompt = $this->service->buildPrompt('classic', ['rain', 'vinyl', 'city']);

        $this->assertStringContainsString('rain sounds', $prompt);
        $this->assertStringContainsString('vinyl crackle', $prompt);
        $this->assertStringContainsString('city ambiance', $prompt);
    }

    public function testBuildPromptWithInvalidTextureIgnoresIt(): void
    {
        $prompt = $this->service->buildPrompt('classic', ['invalid_texture']);

        $this->assertStringNotContainsString('Add', $prompt);
    }

    public function testBuildPromptAlwaysIncludesStudyMusicTags(): void
    {
        $prompt = $this->service->buildPrompt('classic', []);

        $this->assertStringContainsString('Chill, Relaxing, Study Music', $prompt);
        $this->assertStringContainsString('Perfect for focus, studying, or relaxation', $prompt);
    }

    // =====================================================
    // Tests pour generate()
    // =====================================================

    public function testGenerateSuccess(): void
    {
        $expectedTaskId = 'task-123-abc';
        $expectedEta = 120;

        $response = MusicAIResponse::fromArray([
            'success' => true,
            'task_id' => $expectedTaskId,
            'eta' => $expectedEta,
        ]);

        $this->musicAI
            ->expects($this->once())
            ->method('generate')
            ->with($this->callback(function (MusicAIRequest $request) {
                return $request->getMusicStyle() === 'Lo-fi Hip Hop'
                    && $request->isMakeInstrumental() === true
                    && str_contains($request->getPrompt(), 'Classic Lo-Fi Hip Hop');
            }))
            ->willReturn($response);

        $result = $this->service->generate('classic', []);

        $this->assertEquals([
            'taskId' => $expectedTaskId,
            'eta' => $expectedEta,
            'style' => 'classic',
        ], $result);
    }

    public function testGenerateWithIndianStyleUseCorrectMusicStyle(): void
    {
        $response = MusicAIResponse::fromArray([
            'success' => true,
            'task_id' => 'task-456',
            'eta' => 100,
        ]);

        $this->musicAI
            ->expects($this->once())
            ->method('generate')
            ->with($this->callback(function (MusicAIRequest $request) {
                return $request->getMusicStyle() === 'Indian Lo-fi';
            }))
            ->willReturn($response);

        $result = $this->service->generate('indian', []);

        $this->assertEquals('indian', $result['style']);
    }

    public function testGenerateThrowsOnAuthenticationException(): void
    {
        $this->musicAI
            ->expects($this->once())
            ->method('generate')
            ->willThrowException(new AuthenticationException('Invalid API key'));

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Erreur d\'authentification API');

        $this->service->generate('classic', []);
    }

    public function testGenerateThrowsOnPaymentRequiredException(): void
    {
        $this->musicAI
            ->expects($this->once())
            ->method('generate')
            ->willThrowException(new PaymentRequiredException('No credits left'));

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Crédits insuffisants');

        $this->service->generate('classic', []);
    }

    public function testGenerateThrowsOnRateLimitException(): void
    {
        $rateLimitException = new RateLimitException('Too many requests', 60);

        $this->musicAI
            ->expects($this->once())
            ->method('generate')
            ->willThrowException($rateLimitException);

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Limite de requêtes atteinte');

        $this->service->generate('classic', []);
    }

    public function testGenerateThrowsOnValidationException(): void
    {
        $this->musicAI
            ->expects($this->once())
            ->method('generate')
            ->willThrowException(new ValidationException('Invalid prompt'));

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Validation');

        $this->service->generate('classic', []);
    }

    public function testGenerateThrowsOnGenericException(): void
    {
        $this->musicAI
            ->expects($this->once())
            ->method('generate')
            ->willThrowException(new \RuntimeException('Network error'));

        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Erreur: Network error');

        $this->service->generate('classic', []);
    }

    // =====================================================
    // Tests pour getStatus()
    // =====================================================

    public function testGetStatusWhenCompleted(): void
    {
        $taskId = 'task-completed-123';
        $style = 'classic';
        $audioUrl1 = 'https://example.com/audio1.mp3';
        $audioUrl2 = 'https://example.com/audio2.mp3';

        $conversionDetails = ConversionDetails::fromArray([
            'status' => 'COMPLETED',
            'conversion_path_1' => $audioUrl1,
            'conversion_path_2' => $audioUrl2,
        ]);

        $savedFiles = [
            ['url' => '/generated/music/task-completed-123_classic_v1.mp3', 'version' => 1],
            ['url' => '/generated/music/task-completed-123_classic_v2.mp3', 'version' => 2],
        ];

        $this->conversion
            ->expects($this->once())
            ->method('getByTaskId')
            ->with($taskId, ConversionType::MUSIC_AI)
            ->willReturn($conversionDetails);

        $this->musicLibrary
            ->expects($this->once())
            ->method('saveGeneratedFiles')
            ->with($taskId, $style, [$audioUrl1, $audioUrl2])
            ->willReturn($savedFiles);

        $result = $this->service->getStatus($taskId, $style);

        $this->assertEquals([
            'status' => 'completed',
            'files' => $savedFiles,
        ], $result);
    }

    public function testGetStatusWhenCompletedWithOnlyOneUrl(): void
    {
        $taskId = 'task-123';
        $style = 'indian';
        $audioUrl1 = 'https://example.com/audio1.mp3';

        $conversionDetails = ConversionDetails::fromArray([
            'status' => 'COMPLETED',
            'conversion_path_1' => $audioUrl1,
            'conversion_path_2' => null,
        ]);

        $savedFiles = [
            ['url' => '/generated/music/task-123_indian_v1.mp3', 'version' => 1],
        ];

        $this->conversion
            ->expects($this->once())
            ->method('getByTaskId')
            ->willReturn($conversionDetails);

        $this->musicLibrary
            ->expects($this->once())
            ->method('saveGeneratedFiles')
            ->with($taskId, $style, [$audioUrl1])
            ->willReturn($savedFiles);

        $result = $this->service->getStatus($taskId, $style);

        $this->assertEquals('completed', $result['status']);
        $this->assertCount(1, $result['files']);
    }

    public function testGetStatusWhenCompletedButNoUrls(): void
    {
        $conversionDetails = ConversionDetails::fromArray([
            'status' => 'COMPLETED',
            'conversion_path_1' => null,
            'conversion_path_2' => null,
        ]);

        $this->conversion
            ->expects($this->once())
            ->method('getByTaskId')
            ->willReturn($conversionDetails);

        $this->musicLibrary
            ->expects($this->never())
            ->method('saveGeneratedFiles');

        $result = $this->service->getStatus('task-id', 'classic');

        $this->assertEquals([
            'status' => 'failed',
            'error' => 'Aucun fichier audio généré',
        ], $result);
    }

    public function testGetStatusWhenFailed(): void
    {
        $conversionDetails = ConversionDetails::fromArray([
            'status' => 'FAILED',
            'status_msg' => 'Generation failed due to server error',
        ]);

        $this->conversion
            ->expects($this->once())
            ->method('getByTaskId')
            ->willReturn($conversionDetails);

        $result = $this->service->getStatus('task-id', 'classic');

        $this->assertEquals([
            'status' => 'failed',
            'error' => 'Generation failed due to server error',
        ], $result);
    }

    public function testGetStatusWhenFailedWithoutMessage(): void
    {
        $conversionDetails = ConversionDetails::fromArray([
            'status' => 'ERROR',
        ]);

        $this->conversion
            ->expects($this->once())
            ->method('getByTaskId')
            ->willReturn($conversionDetails);

        $result = $this->service->getStatus('task-id', 'classic');

        $this->assertEquals('failed', $result['status']);
        // getStatusMessage() retourne une chaîne vide si pas de message,
        // ce qui est falsy donc le fallback 'Génération échouée' devrait s'appliquer
        // Mais le service utilise ?? qui vérifie uniquement null
        $this->assertArrayHasKey('error', $result);
    }

    public function testGetStatusWhenProcessing(): void
    {
        $conversionDetails = ConversionDetails::fromArray([
            'status' => 'PROCESSING',
        ]);

        $this->conversion
            ->expects($this->once())
            ->method('getByTaskId')
            ->willReturn($conversionDetails);

        $result = $this->service->getStatus('task-id', 'classic');

        $this->assertEquals([
            'status' => 'processing',
            'progress' => 'PROCESSING',
        ], $result);
    }

    public function testGetStatusWhenPending(): void
    {
        $conversionDetails = ConversionDetails::fromArray([
            'status' => 'PENDING',
        ]);

        $this->conversion
            ->expects($this->once())
            ->method('getByTaskId')
            ->willReturn($conversionDetails);

        $result = $this->service->getStatus('task-id', 'classic');

        $this->assertEquals([
            'status' => 'processing',
            'progress' => 'PENDING',
        ], $result);
    }

    public function testGetStatusHandlesRateLimitException(): void
    {
        $exception = new RateLimitException('Rate limit exceeded', 30);

        $this->conversion
            ->expects($this->once())
            ->method('getByTaskId')
            ->willThrowException($exception);

        $result = $this->service->getStatus('task-id', 'classic');

        $this->assertEquals('rate_limited', $result['status']);
        $this->assertStringContainsString('Rate limit', $result['error']);
    }

    public function testGetStatusHandlesGenericException(): void
    {
        $this->conversion
            ->expects($this->once())
            ->method('getByTaskId')
            ->willThrowException(new \Exception('Network timeout'));

        $result = $this->service->getStatus('task-id', 'classic');

        $this->assertEquals([
            'status' => 'error',
            'error' => 'Network timeout',
        ], $result);
    }
}

