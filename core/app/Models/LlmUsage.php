<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string|null $conversation_id
 * @property string $key_source
 * @property string $provider
 * @property string $model
 * @property int $input_tokens
 * @property int $output_tokens
 * @property float $credits_used
 * @property int $latency_ms
 * @property string $status
 * @property string|null $error_code
 * @property Carbon|null $created_at
 */
#[Fillable(['user_id', 'conversation_id', 'message_id', 'key_source', 'provider', 'model', 'input_tokens', 'output_tokens', 'credits_used', 'latency_ms', 'status', 'error_code'])]
class LlmUsage extends Model
{
    /** 1 credit = 1,000 tokens (before per-model credit_multiplier). */
    public const TOKENS_PER_CREDIT = 1000;

    /** Converts real token usage into fractional credits (2 decimal places). */
    public static function calculateCredits(int $inputTokens, int $outputTokens, float $multiplier = 1.0): float
    {
        $totalTokens = max(0, $inputTokens) + max(0, $outputTokens);
        if ($totalTokens === 0 || $multiplier <= 0) {
            return 0.0;
        }

        $raw = ($totalTokens / self::TOKENS_PER_CREDIT) * $multiplier;

        return max(0.01, round($raw, 2));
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

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'input_tokens' => 'integer',
            'output_tokens' => 'integer',
            'credits_used' => 'float',
            'latency_ms' => 'integer',
        ];
    }
}
