<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A private user-uploaded image/document or Lumi-generated image attached to a chat message.
 *
 * @property string $id
 * @property int $user_id
 * @property string|null $conversation_id
 * @property string|null $message_id
 * @property string $kind
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size_bytes
 * @property string|null $extracted_text
 * @property string|null $prompt
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'user_id',
    'conversation_id',
    'message_id',
    'kind',
    'disk',
    'path',
    'original_name',
    'mime_type',
    'size_bytes',
    'extracted_text',
    'prompt',
])]
class Attachment extends Model
{
    use HasUlids;

    public const KIND_IMAGE = 'image';

    public const KIND_DOCUMENT = 'document';

    public const KIND_GENERATED_IMAGE = 'generated_image';

    public function isImage(): bool
    {
        return in_array($this->kind, [self::KIND_IMAGE, self::KIND_GENERATED_IMAGE], true);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    /** @return BelongsTo<Message, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /** @return array<string, mixed> */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size_bytes' => $this->size_bytes,
            'url' => "/api/v1/attachments/{$this->id}",
            'prompt' => $this->prompt,
        ];
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }
}
