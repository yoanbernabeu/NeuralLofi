<?php

declare(strict_types=1);

namespace App\Service;

use YoanBernabeu\MusicGptBundle\Contract\ConversionServiceInterface;
use YoanBernabeu\MusicGptBundle\Contract\MusicAIServiceInterface;
use YoanBernabeu\MusicGptBundle\DTO\MusicAI\MusicAIRequest;
use YoanBernabeu\MusicGptBundle\Enum\ConversionType;
use YoanBernabeu\MusicGptBundle\Exception\AuthenticationException;
use YoanBernabeu\MusicGptBundle\Exception\PaymentRequiredException;
use YoanBernabeu\MusicGptBundle\Exception\RateLimitException;
use YoanBernabeu\MusicGptBundle\Exception\ValidationException;

final class MusicGeneratorService
{
    private const STYLE_PROMPTS = [
        'classic' => 'Classic Lo-Fi Hip Hop beat with jazzy piano chords, mellow saxophone, dusty drum breaks, warm bass, nostalgic 90s vibe, boom-bap groove',
        'indian' => 'Indian Lo-Fi with sitar melodies, tabla rhythms, tanpura drone, raga scales, Bollywood samples, meditative spiritual atmosphere',
        'african' => 'African Lo-Fi with talking drums, kalimba, djembe percussion, afrobeat rhythms, highlife guitar, kora, tribal organic textures',
        'asian' => 'Asian Lo-Fi with koto melodies, shakuhachi flute, pentatonic scales, zen temple bells, meditation bowls, peaceful oriental atmosphere',
        'latino' => 'Latino Lo-Fi with bossa nova guitar, congas and bongos percussion, Brazilian jazz piano, tropical vibes, salsa rhythms',
    ];

    private const STYLE_MUSIC_STYLES = [
        'classic' => 'Lo-fi Hip Hop',
        'indian' => 'Indian Lo-fi',
        'african' => 'African Lo-fi',
        'asian' => 'Asian Lo-fi',
        'latino' => 'Latino Lo-fi',
    ];

    private const TEXTURE_PROMPTS = [
        'rain' => 'ambient rain sounds',
        'vinyl' => 'warm vinyl crackle and tape saturation',
        'city' => 'distant city ambiance',
        'typing' => 'soft keyboard typing sounds',
    ];

    public function __construct(
        private readonly MusicAIServiceInterface $musicAI,
        private readonly ConversionServiceInterface $conversion,
        private readonly MusicLibraryServiceInterface $musicLibrary,
        private readonly string $musicDirectory,
    ) {
    }

    /**
     * Lance une nouvelle génération musicale.
     *
     * @param array<string> $textures
     * @return array{taskId: string, eta: int, style: string}
     * @throws \Exception
     */
    public function generate(string $style, array $textures): array
    {
        $prompt = $this->buildPrompt($style, $textures);
        $musicStyle = self::STYLE_MUSIC_STYLES[$style] ?? 'Lo-fi Hip Hop';

        try {
            $request = new MusicAIRequest(
                musicStyle: $musicStyle,
                prompt: $prompt,
                makeInstrumental: true,
            );

            $response = $this->musicAI->generate($request);

            return [
                'taskId' => $response->getTaskId(),
                'eta' => $response->getEta(),
                'style' => $style,
            ];
        } catch (AuthenticationException $e) {
            throw new \Exception('Erreur d\'authentification API: ' . $e->getMessage());
        } catch (PaymentRequiredException $e) {
            throw new \Exception('Crédits insuffisants: ' . $e->getMessage());
        } catch (RateLimitException $e) {
            throw new \Exception('Limite de requêtes atteinte. Réessayez dans ' . $e->getRetryAfter() . ' secondes.');
        } catch (ValidationException $e) {
            throw new \Exception('Validation: ' . $e->getMessage());
        } catch (\Throwable $e) {
            throw new \Exception('Erreur: ' . $e->getMessage());
        }
    }

    /**
     * Vérifie le statut d'une génération et télécharge les fichiers si terminé.
     *
     * @return array{status: string, progress?: string, files?: array, error?: string}
     */
    public function getStatus(string $taskId, string $style): array
    {
        try {
            $details = $this->conversion->getByTaskId($taskId, ConversionType::MUSIC_AI);

            if ($details->isCompleted()) {
                $urls = [
                    $details->getAudioUrl1(),
                    $details->getAudioUrl2(),
                ];

                // Filtrer les URLs nulles
                $urls = array_filter($urls);

                if (empty($urls)) {
                    return [
                        'status' => 'failed',
                        'error' => 'Aucun fichier audio généré',
                    ];
                }

                // Télécharger et sauvegarder les fichiers
                $files = $this->musicLibrary->saveGeneratedFiles($taskId, $style, $urls);

                return [
                    'status' => 'completed',
                    'files' => $files,
                ];
            }

            if ($details->isFailed()) {
                return [
                    'status' => 'failed',
                    'error' => $details->getStatusMessage() ?? 'Génération échouée',
                ];
            }

            return [
                'status' => 'processing',
                'progress' => $details->getStatus() ?? 'Generating audio...',
            ];
        } catch (RateLimitException $e) {
            return [
                'status' => 'rate_limited',
                'error' => 'Rate limit. Retry after ' . $e->getRetryAfter() . 's',
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'error' => $e->getMessage(),
            ];
        }
    }

    private const STYLE_TAGS = [
        'classic' => 'Lo-Fi Hip Hop, Jazzy, Boom Bap, Chillhop, 90s Vibes, Study Beats',
        'indian' => 'Indian Fusion, Bollywood Lo-Fi, Raga, Spiritual, Meditation, Eastern',
        'african' => 'Afrobeat, African Fusion, Tribal, Highlife, World Music, Organic',
        'asian' => 'Asian Lo-Fi, Zen, Japanese, Chinese, Oriental, Meditation, Peaceful',
        'latino' => 'Bossa Nova, Latin Jazz, Tropical, Brazilian, Caribbean, Salsa Lo-Fi',
    ];

    /**
     * Construit le prompt dynamiquement à partir du style et des textures.
     *
     * @param array<string> $textures
     */
    public function buildPrompt(string $style, array $textures): string
    {
        $basePrompt = self::STYLE_PROMPTS[$style] ?? self::STYLE_PROMPTS['classic'];
        $styleTags = self::STYLE_TAGS[$style] ?? self::STYLE_TAGS['classic'];

        $textureAdditions = [];
        foreach ($textures as $texture) {
            if (isset(self::TEXTURE_PROMPTS[$texture])) {
                $textureAdditions[] = self::TEXTURE_PROMPTS[$texture];
            }
        }

        $prompt = $basePrompt;

        if (!empty($textureAdditions)) {
            $prompt .= '. Add ' . implode(', ', $textureAdditions);
        }

        $prompt .= '. Tags: ' . $styleTags . ', Chill, Relaxing, Study Music. Perfect for focus, studying, or relaxation.';

        return $prompt;
    }
}

