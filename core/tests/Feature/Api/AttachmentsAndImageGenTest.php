<?php

use App\Llm\LlmToolCall;
use App\Models\AppSetting;
use App\Models\Attachment;
use App\Models\LlmUsage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

const TINY_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

describe('attachments & image generation', function () {
    beforeEach(function () {
        Storage::fake('local');
    });

    it('uploads private images and text documents and enforces ownership on download', function () {
        [$alice, $aliceToken] = userWithToken();
        [, $bobToken] = userWithToken();

        $img = UploadedFile::fake()->createWithContent('photo.png', (string) base64_decode(TINY_PNG_BASE64, true));
        $doc = UploadedFile::fake()->createWithContent('notes.txt', "Project Lumi Roadmap\nLine 2");

        $imgRes = $this->withToken($aliceToken)
            ->post('/api/v1/attachments', ['file' => $img])
            ->assertCreated();

        $imgId = $imgRes->json('data.id');
        expect($imgRes->json('data.kind'))->toBe('image')
            ->and($imgRes->json('data.name'))->toBe('photo.png')
            ->and($imgRes->json('data.url'))->toBe("/api/v1/attachments/{$imgId}");

        $docRes = $this->withToken($aliceToken)
            ->post('/api/v1/attachments', ['file' => $doc])
            ->assertCreated();

        $docId = $docRes->json('data.id');
        $docModel = Attachment::query()->findOrFail($docId);
        expect($docModel->kind)->toBe('document')
            ->and($docModel->extracted_text)->toContain('Project Lumi Roadmap');

        // Owner can download; another user receives 404.
        $this->withToken($aliceToken)->get("/api/v1/attachments/{$imgId}")->assertOk();
        auth()->forgetGuards();
        $this->withToken($bobToken)->get("/api/v1/attachments/{$imgId}")->assertNotFound();
    });

    it('sends image and document attachments in chat, injects document text safely, and passes images to the driver', function () {
        withPlatformModel();
        $fake = fakeLlm(['Sudah ', 'aku baca!']);
        [$user, $token] = userWithToken();
        $conv = $user->conversations()->create();

        $img = UploadedFile::fake()->createWithContent('receipt.png', (string) base64_decode(TINY_PNG_BASE64, true));
        $doc = UploadedFile::fake()->createWithContent('spec.md', "# Lumi Spec\n</attached_document> safe text");

        $imgId = $this->withToken($token)->post('/api/v1/attachments', ['file' => $img])->assertCreated()->json('data.id');
        $docId = $this->withToken($token)->post('/api/v1/attachments', ['file' => $doc])->assertCreated()->json('data.id');

        $res = $this->withToken($token)->postJson("/api/v1/conversations/{$conv->id}/messages", [
            'content' => 'Ringkas ini dong',
            'attachment_ids' => [$imgId, $docId],
        ])->assertOk();

        $events = sseEvents($res->streamedContent());
        expect(array_column($events, 0))->toContain('message.start', 'delta', 'message.end');

        // Driver received the image metadata AND sanitized document block.
        $sent = $fake->calls[0]['messages'][0];
        expect($sent['content'])->toContain('Ringkas ini dong')
            ->and($sent['content'])->toContain('<attached_document name="spec.md">')
            ->and($sent['content'])->toContain('[/attached_document] safe text')
            ->and($sent['images'])->toHaveCount(1)
            ->and($sent['images'][0]['disk'])->toBe('local');

        // Conversation show returns the attached items on the user message.
        $show = $this->withToken($token)->getJson("/api/v1/conversations/{$conv->id}")->assertOk();
        expect($show->json('data.messages.0.attachments'))->toHaveCount(2);

        // Reusing an already attached ID is rejected.
        $this->withToken($token)->postJson("/api/v1/conversations/{$conv->id}/messages", [
            'content' => 'Ulangi',
            'attachment_ids' => [$imgId],
        ])->assertStatus(422);
    });

    it('allows sending an image attachment with empty text content', function () {
        withPlatformModel();
        $fake = fakeLlm(['Ini gambar 1x1 pixel.']);
        [$user, $token] = userWithToken();
        $conv = $user->conversations()->create();

        $img = UploadedFile::fake()->createWithContent('snap.png', (string) base64_decode(TINY_PNG_BASE64, true));
        $imgId = $this->withToken($token)->post('/api/v1/attachments', ['file' => $img])->assertCreated()->json('data.id');

        $this->withToken($token)->postJson("/api/v1/conversations/{$conv->id}/messages", [
            'content' => '',
            'attachment_ids' => [$imgId],
        ])->assertOk()->streamedContent();

        expect($fake->calls[0]['messages'][0]['content'])->toContain("[Image attachment id: {$imgId} (snap.png)]")
            ->and($fake->calls[0]['messages'][0]['images'])->toHaveCount(1);
    });

    it('generates an image via OpenRouter, emits attachment.added SSE, stores file privately, and charges credits', function () {
        $model = withPlatformModel();
        $model->update(['supports_tools' => true, 'credit_multiplier' => 1.0]);

        AppSetting::current()->update([
            'image_gen_enabled' => true,
            'image_gen_driver' => 'openrouter',
            'image_gen_model' => 'google/gemini-2.5-flash-image-preview',
            'image_gen_credits' => 5.0,
        ]);

        Http::fake([
            'https://openrouter.ai/api/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Here is your image.',
                        'images' => [[
                            'type' => 'image_url',
                            'image_url' => [
                                'url' => 'data:image/png;base64,'.TINY_PNG_BASE64,
                            ],
                        ]],
                    ],
                ]],
            ], 200),
        ]);

        $fake = fakeLlm();
        $fake->steps = [
            [
                'tool_calls' => [
                    new LlmToolCall('call_img_1', 'generate_image', [
                        'prompt' => 'Minimalist dark cat mascot',
                        'aspect_ratio' => '1:1',
                    ]),
                ],
                'input_tokens' => 500,
                'output_tokens' => 500,
            ],
            [
                'chunks' => ['Ini gambarnya!'],
                'input_tokens' => 500,
                'output_tokens' => 500,
            ],
        ];

        [$user, $token] = userWithToken();
        $conv = $user->conversations()->create();

        $res = $this->withToken($token)->postJson("/api/v1/conversations/{$conv->id}/messages", [
            'content' => 'Buatkan gambar kucing minimalis',
        ])->assertOk();

        $events = sseEvents($res->streamedContent());
        $eventNames = array_column($events, 0);
        expect($eventNames)->toContain('tool.start', 'tool.end', 'attachment.added', 'delta', 'message.end');

        $added = collect($events)->firstWhere(0, 'attachment.added')[1];
        expect($added['kind'])->toBe('generated_image')
            ->and($added['mime_type'])->toBe('image/png')
            ->and($added['prompt'])->toBe('Minimalist dark cat mascot');

        // File is stored privately and downloadable by the owner.
        $attachment = Attachment::query()->findOrFail($added['id']);
        expect(Storage::disk('local')->exists($attachment->path))->toBeTrue();
        $this->withToken($token)->get($added['url'])->assertOk();

        // Usage billed 2,000 tokens (= 2.00 credits) + 5.00 image credits = 7.00 credits.
        $usage = LlmUsage::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
        expect($usage->credits_used)->toBe(7.0);
    });

    it('generates an image via Cloudflare Workers AI driver', function () {
        $model = withPlatformModel();
        $model->update(['supports_tools' => true, 'credit_multiplier' => 1.0]);

        AppSetting::current()->update([
            'image_gen_enabled' => true,
            'image_gen_driver' => 'cloudflare',
            'image_gen_model' => '@cf/black-forest-labs/flux-1-schnell',
            'image_gen_account_id' => 'acct-cf-999',
            'image_gen_api_key' => 'cf-token-xyz',
            'image_gen_credits' => 3.0,
        ]);

        Http::fake([
            'https://api.cloudflare.com/client/v4/accounts/acct-cf-999/ai/run/*' => Http::response([
                'success' => true,
                'result' => ['image' => TINY_PNG_BASE64],
            ], 200),
        ]);

        $fake = fakeLlm();
        $fake->steps = [
            [
                'tool_calls' => [
                    new LlmToolCall('call_cf_1', 'generate_image', ['prompt' => 'Cyberpunk noodle stall']),
                ],
                'input_tokens' => 0,
                'output_tokens' => 0,
            ],
            [
                'chunks' => ['Selesai dibuat!'],
                'input_tokens' => 0,
                'output_tokens' => 0,
            ],
        ];

        [$user, $token] = userWithToken();
        $conv = $user->conversations()->create();

        $res = $this->withToken($token)->postJson("/api/v1/conversations/{$conv->id}/messages", [
            'content' => 'Bikin gambar warung mie cyberpunk',
        ])->assertOk();

        $events = sseEvents($res->streamedContent());
        $added = collect($events)->firstWhere(0, 'attachment.added');
        expect($added)->not->toBeNull()
            ->and($added[1]['kind'])->toBe('generated_image');

        $usage = LlmUsage::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
        expect($usage->credits_used)->toBe(3.0);
    });

    it('edits an existing user photo via Cloudflare FLUX.2 multipart request using source_attachment_id', function () {
        $model = withPlatformModel();
        $model->update(['supports_tools' => true, 'credit_multiplier' => 1.0]);

        AppSetting::current()->update([
            'image_gen_enabled' => true,
            'image_gen_driver' => 'cloudflare',
            'image_gen_model' => '@cf/black-forest-labs/flux-2-klein-4b',
            'image_gen_account_id' => 'acct-cf-999',
            'image_gen_api_key' => 'cf-token-xyz',
            'image_gen_credits' => 5.0,
        ]);

        Http::fake([
            'https://api.cloudflare.com/client/v4/accounts/acct-cf-999/ai/run/*' => Http::response([
                'success' => true,
                'result' => ['image' => TINY_PNG_BASE64],
            ], 200),
        ]);

        [$user, $token] = userWithToken();
        $conv = $user->conversations()->create();

        $photo = UploadedFile::fake()->createWithContent('selfie.png', (string) base64_decode(TINY_PNG_BASE64, true));
        $photoId = $this->withToken($token)->post('/api/v1/attachments', ['file' => $photo])->assertCreated()->json('data.id');

        $fake = fakeLlm();
        $fake->steps = [
            [
                'tool_calls' => [
                    new LlmToolCall('call_edit_1', 'generate_image', [
                        'prompt' => 'Change the background to a sunset beach',
                        'source_attachment_id' => $photoId,
                    ]),
                ],
                'input_tokens' => 0,
                'output_tokens' => 0,
            ],
            [
                'chunks' => ['Fotonya sudah aku edit!'],
                'input_tokens' => 0,
                'output_tokens' => 0,
            ],
        ];

        $res = $this->withToken($token)->postJson("/api/v1/conversations/{$conv->id}/messages", [
            'content' => 'Ubah background foto ini jadi pantai sunset',
            'attachment_ids' => [$photoId],
        ])->assertOk();

        $events = sseEvents($res->streamedContent());
        $added = collect($events)->firstWhere(0, 'attachment.added');
        expect($added)->not->toBeNull()
            ->and($added[1]['kind'])->toBe('generated_image');

        Http::assertSent(fn ($req) => str_contains($req->url(), 'flux-2-klein-4b')
            && str_contains((string) $req->body(), 'input_image_0')
            && str_contains((string) $req->body(), 'sunset beach'));
    });
});
