<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\User;
use App\Services\Attachments\DocumentTextExtractor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Private upload and download endpoints for chat images, documents, and generated images. */
class AttachmentController extends Controller
{
    public function __construct(
        private readonly DocumentTextExtractor $extractor,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'file' => [
                'required',
                'file',
                'max:10240', // 10 MB
                'mimes:jpg,jpeg,png,webp,pdf,txt,md,csv,json',
            ],
        ]);

        /** @var User $user */
        $user = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('file');

        $mime = (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream');
        $ext = strtolower((string) ($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin'));
        $isImage = str_starts_with($mime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true);

        $disk = (string) config('filesystems.attachments_disk', 'local');
        $storedPath = $file->store("attachments/{$user->id}", $disk);
        abort_unless(is_string($storedPath) && $storedPath !== '', 500, 'Failed to store attachment.');

        $extracted = null;
        if (! $isImage) {
            $absPath = Storage::disk($disk)->path($storedPath);
            $extracted = $this->extractor->extract($absPath, $mime, $ext);
        }

        /** @var Attachment $attachment */
        $attachment = Attachment::create([
            'user_id' => $user->id,
            'kind' => $isImage ? Attachment::KIND_IMAGE : Attachment::KIND_DOCUMENT,
            'disk' => $disk,
            'path' => $storedPath,
            'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'mime_type' => $mime,
            'size_bytes' => (int) $file->getSize(),
            'extracted_text' => $extracted,
        ]);

        return response()->json(['data' => $attachment->toApiArray()], 201);
    }

    public function show(Request $request, Attachment $attachment): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($attachment->user_id === $user->id, 404);
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404);

        $safeName = str_replace(['"', '\\', "\r", "\n"], '', $attachment->original_name);

        return Storage::disk($attachment->disk)->response(
            $attachment->path,
            $safeName,
            [
                'Content-Type' => $attachment->mime_type,
                'Cache-Control' => 'private, max-age=86400',
            ],
        );
    }
}
