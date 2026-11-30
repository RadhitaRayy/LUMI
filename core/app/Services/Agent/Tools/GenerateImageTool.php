<?php

namespace App\Services\Agent\Tools;

use App\Enums\Role;
use App\Llm\LlmToolDefinition;
use App\Llm\LlmToolParam;
use App\Models\AppSetting;
use App\Models\Attachment;
use App\Models\LlmProvider;
use App\Models\ToolPolicy;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class GenerateImageTool implements AgentTool
{
    public const DRIVER_OPENROUTER = 'openrouter';

    public const DRIVER_CLOUDFLARE = 'cloudflare';

    /** @var list<string> */
    public const DRIVERS = [
        self::DRIVER_OPENROUTER,
        self::DRIVER_CLOUDFLARE,
    ];

    /** @var list<string> */
    private const ASPECT_RATIOS = ['1:1', '16:9', '9:16', '4:3'];

    public function name(): string
    {
        return 'generate_image';
    }

    public function label(): string
    {
        return __('Generate image');
    }

    public function description(): string
    {
        return __('Generate an image from a text description.');
    }

    public function defaultMode(Role $role): string
    {
        return ToolPolicy::MODE_AUTO;
    }

    public function isAvailable(): bool
    {
        $settings = AppSetting::current();

        if (! $settings->image_gen_enabled) {
            return false;
        }

        $driver = (string) ($settings->image_gen_driver ?? '');
        $model = trim((string) ($settings->image_gen_model ?? ''));
        if (! in_array($driver, self::DRIVERS, true) || $model === '') {
            return false;
        }

        if ($driver === self::DRIVER_OPENROUTER) {
            return $this->resolveOpenRouterKey($settings) !== '';
        }

        return trim((string) $settings->image_gen_api_key) !== ''
            && trim((string) $settings->image_gen_account_id) !== '';
    }

    public function definition(): LlmToolDefinition
    {
        return new LlmToolDefinition(
            name: $this->name(),
            description: 'Generate an image from a detailed visual description and attach it directly to the reply.',
            parameters: [
                new LlmToolParam('prompt', 'string', 'Detailed description of the image to generate, including subject, style, lighting, and mood.'),
                new LlmToolParam('aspect_ratio', 'enum', 'Desired image aspect ratio.', required: false, enum: self::ASPECT_RATIOS),
            ],
        );
    }

    public function execute(User $user, array $arguments): ToolExecutionResult
    {
        $prompt = is_string($arguments['prompt'] ?? null) ? trim($arguments['prompt']) : '';
        if ($prompt === '') {
            return ToolExecutionResult::error('Image prompt is required.', __('Missing prompt'));
        }

        $rawRatio = is_string($arguments['aspect_ratio'] ?? null) ? trim($arguments['aspect_ratio']) : '1:1';
        $aspectRatio = in_array($rawRatio, self::ASPECT_RATIOS, true) ? $rawRatio : '1:1';

        $settings = AppSetting::current();
        if (! $settings->image_gen_enabled) {
            return ToolExecutionResult::error('Image generation is disabled.', __('Image generation disabled'));
        }

        $driver = (string) ($settings->image_gen_driver ?? '');
        $model = trim((string) ($settings->image_gen_model ?? ''));
        $apiKey = $driver === self::DRIVER_OPENROUTER
            ? $this->resolveOpenRouterKey($settings)
            : trim((string) $settings->image_gen_api_key);
        $accountId = trim((string) ($settings->image_gen_account_id ?? ''));

        if (! in_array($driver, self::DRIVERS, true) || $model === '' || $apiKey === '') {
            return ToolExecutionResult::error('Image generation provider is not fully configured.', __('Image generation not configured'));
        }

        if ($driver === self::DRIVER_CLOUDFLARE && $accountId === '') {
            return ToolExecutionResult::error('Cloudflare Account ID is not configured.', __('Image generation not configured'));
        }

        $usesPlatformCredits = $user->activeAiKey() === null;
        $creditCost = $usesPlatformCredits ? max(0.0, (float) $settings->image_gen_credits) : 0.0;

        if ($usesPlatformCredits && $creditCost > 0) {
            $limit = $user->effectiveMonthlyCredits();
            $used = $user->platformCreditsUsedInMonth();
            if ($used + $creditCost > $limit) {
                return ToolExecutionResult::error(
                    "Insufficient monthly credits to generate an image (requires {$creditCost} credits).",
                    __('Insufficient credits'),
                );
            }
        }

        try {
            $generated = $this->generateBytes($driver, $model, $apiKey, $accountId, $prompt, $aspectRatio);
        } catch (Throwable $e) {
            report($e);

            return ToolExecutionResult::error(
                'Image generation failed: '.Str::limit($e->getMessage(), 160),
                __('Image generation failed'),
            );
        }

        $ext = $this->extensionForMime($generated['mime']);
        $ulid = (string) Str::ulid();
        $disk = 'local';
        $path = "attachments/{$user->id}/{$ulid}.{$ext}";

        Storage::disk($disk)->put($path, $generated['bytes']);

        /** @var Attachment $attachment */
        $attachment = Attachment::create([
            'user_id' => $user->id,
            'kind' => Attachment::KIND_GENERATED_IMAGE,
            'disk' => $disk,
            'path' => $path,
            'original_name' => 'lumi-image-'.strtolower(substr($ulid, -6)).".{$ext}",
            'mime_type' => $generated['mime'],
            'size_bytes' => strlen($generated['bytes']),
            'prompt' => Str::limit($prompt, 1000, ''),
        ]);

        return ToolExecutionResult::ok(
            output: 'Image generated successfully and attached directly to this assistant message. Briefly acknowledge or describe it without fabricating image URLs.',
            summary: __('Image generated'),
            attachment: $attachment,
            extraCredits: $creditCost,
        );
    }

    /**
     * Verifies image generation credentials from Lumi Console using a minimal prompt.
     *
     * @return array{ok: bool, message: string}
     */
    public function testConnection(string $driver, string $model, ?string $apiKey, ?string $accountId): array
    {
        $model = trim($model);
        if (! in_array($driver, self::DRIVERS, true)) {
            return ['ok' => false, 'message' => 'Driver generate gambar tidak dikenal.'];
        }
        if ($model === '') {
            return ['ok' => false, 'message' => 'Model ID belum diisi.'];
        }

        $resolvedKey = trim((string) $apiKey);
        if ($driver === self::DRIVER_OPENROUTER && $resolvedKey === '') {
            $resolvedKey = $this->activePlatformOpenRouterKey();
        }
        if ($resolvedKey === '') {
            return ['ok' => false, 'message' => 'API key belum diisi (dan tidak ada provider OpenRouter aktif).'];
        }

        $resolvedAccount = trim((string) $accountId);
        if ($driver === self::DRIVER_CLOUDFLARE && $resolvedAccount === '') {
            return ['ok' => false, 'message' => 'Cloudflare Account ID belum diisi.'];
        }

        try {
            $result = $this->generateBytes(
                $driver,
                $model,
                $resolvedKey,
                $resolvedAccount,
                'A simple flat lime green circle centered on a dark charcoal background',
                '1:1',
            );
            $kb = max(1, (int) round(strlen($result['bytes']) / 1024));

            return ['ok' => true, 'message' => "Generate gambar berhasil ({$result['mime']}, {$kb} KB)."];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Gagal generate gambar: '.Str::limit($e->getMessage(), 160)];
        }
    }

    public function hasActiveOpenRouterProvider(): bool
    {
        return $this->activePlatformOpenRouterKey() !== '';
    }

    /**
     * @return array{bytes: string, mime: string}
     */
    private function generateBytes(
        string $driver,
        string $model,
        string $apiKey,
        string $accountId,
        string $prompt,
        string $aspectRatio,
    ): array {
        return match ($driver) {
            self::DRIVER_OPENROUTER => $this->generateViaOpenRouter($model, $apiKey, $prompt, $aspectRatio),
            self::DRIVER_CLOUDFLARE => $this->generateViaCloudflare($model, $apiKey, $accountId, $prompt),
            default => throw new RuntimeException("Unsupported driver: {$driver}"),
        };
    }

    /**
     * @return array{bytes: string, mime: string}
     */
    private function generateViaOpenRouter(string $model, string $apiKey, string $prompt, string $aspectRatio): array
    {
        $response = Http::timeout(90)
            ->withToken($apiKey)
            ->withHeaders([
                'HTTP-Referer' => (string) config('app.url', 'https://lumi.app'),
                'X-Title' => 'Lumi',
            ])
            ->post('https://openrouter.ai/api/v1/chat/completions', [
                'model' => $model,
                'modalities' => ['image', 'text'],
                'messages' => [
                    ['role' => 'user', 'content' => $prompt],
                ],
                'image_config' => [
                    'aspect_ratio' => $aspectRatio,
                ],
            ])
            ->throw();

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new RuntimeException('Empty response from OpenRouter.');
        }

        $imageUrl = $this->extractOpenRouterImageUrl($payload);
        if ($imageUrl === null) {
            throw new RuntimeException('Model did not return an image. Make sure the selected model supports image output.');
        }

        return $this->decodeImageReference($imageUrl);
    }

    /**
     * @return array{bytes: string, mime: string}
     */
    private function generateViaCloudflare(string $model, string $apiKey, string $accountId, string $prompt): array
    {
        $endpoint = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/ai/run/%s',
            rawurlencode($accountId),
            ltrim($model, '/'),
        );

        $response = Http::timeout(90)
            ->withToken($apiKey)
            ->post($endpoint, [
                'prompt' => $prompt,
            ])
            ->throw();

        $contentType = strtolower((string) $response->header('Content-Type'));
        if (str_starts_with($contentType, 'image/')) {
            $mime = explode(';', $contentType)[0];
            $bytes = $response->body();
            if ($bytes === '') {
                throw new RuntimeException('Cloudflare returned an empty image body.');
            }

            return ['bytes' => $bytes, 'mime' => $mime];
        }

        $base64 = $response->json('result.image');
        if (is_string($base64) && $base64 !== '') {
            if (str_starts_with($base64, 'data:image/')) {
                return $this->decodeImageReference($base64);
            }

            $bytes = base64_decode($base64, true);
            if ($bytes === false || $bytes === '') {
                throw new RuntimeException('Failed to decode base64 image from Cloudflare.');
            }

            return ['bytes' => $bytes, 'mime' => $this->sniffImageMime($bytes)];
        }

        throw new RuntimeException('Cloudflare Workers AI did not return an image.');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function extractOpenRouterImageUrl(array $payload): ?string
    {
        $choices = $payload['choices'] ?? null;
        if (! is_array($choices) || ! isset($choices[0]) || ! is_array($choices[0])) {
            return null;
        }

        $message = $choices[0]['message'] ?? null;
        if (! is_array($message)) {
            return null;
        }

        $images = $message['images'] ?? null;
        if (is_array($images)) {
            foreach ($images as $img) {
                if (! is_array($img)) {
                    continue;
                }
                if (is_array($img['image_url'] ?? null) && is_string($img['image_url']['url'] ?? null)) {
                    return $img['image_url']['url'];
                }
                if (is_string($img['url'] ?? null)) {
                    return $img['url'];
                }
            }
        }

        $content = $message['content'] ?? null;
        if (is_array($content)) {
            foreach ($content as $part) {
                if (! is_array($part)) {
                    continue;
                }
                if (is_array($part['image_url'] ?? null) && is_string($part['image_url']['url'] ?? null)) {
                    return $part['image_url']['url'];
                }
            }
        }

        return null;
    }

    /**
     * @return array{bytes: string, mime: string}
     */
    private function decodeImageReference(string $ref): array
    {
        if (preg_match('/^data:(image\/[a-z0-9.+-]+);base64,(.+)$/is', $ref, $m) === 1) {
            $bytes = base64_decode($m[2], true);
            if ($bytes === false || $bytes === '') {
                throw new RuntimeException('Invalid base64 image payload.');
            }

            return ['bytes' => $bytes, 'mime' => strtolower($m[1])];
        }

        if (str_starts_with($ref, 'https://')) {
            $download = Http::timeout(30)->get($ref)->throw();
            $bytes = $download->body();
            if ($bytes === '' || strlen($bytes) > 10 * 1024 * 1024) {
                throw new RuntimeException('Downloaded image is empty or exceeds 10 MB.');
            }
            $ct = strtolower((string) $download->header('Content-Type'));
            $mime = str_starts_with($ct, 'image/') ? explode(';', $ct)[0] : $this->sniffImageMime($bytes);

            return ['bytes' => $bytes, 'mime' => $mime];
        }

        throw new RuntimeException('Unsupported image reference returned by provider.');
    }

    private function sniffImageMime(string $bytes): string
    {
        if (str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            return 'image/png';
        }
        if (str_starts_with($bytes, "\xFF\xD8\xFF")) {
            return 'image/jpeg';
        }
        if (str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP') {
            return 'image/webp';
        }

        return 'image/png';
    }

    private function extensionForMime(string $mime): string
    {
        return match (strtolower($mime)) {
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/webp' => 'webp',
            default => 'png',
        };
    }

    private function resolveOpenRouterKey(AppSetting $settings): string
    {
        $dedicated = trim((string) ($settings->image_gen_api_key ?? ''));
        if ($dedicated !== '') {
            return $dedicated;
        }

        return $this->activePlatformOpenRouterKey();
    }

    private function activePlatformOpenRouterKey(): string
    {
        /** @var LlmProvider|null $provider */
        $provider = LlmProvider::query()
            ->where('driver', 'openrouter')
            ->where('is_enabled', true)
            ->orderBy('id')
            ->first();

        return $provider !== null ? trim((string) ($provider->api_key ?? '')) : '';
    }
}
