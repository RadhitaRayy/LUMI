<?php

require_once __DIR__.'/helpers.php';

use App\Models\LlmUsage;

describe('monthly token-backed credits', function () {
    it('calculates fractional credits accurately from real tokens and model multiplier', function () {
        expect(LlmUsage::calculateCredits(893, 89, 1.0))->toBe(0.98)
            ->and(LlmUsage::calculateCredits(1897, 511, 1.0))->toBe(2.41)
            ->and(LlmUsage::calculateCredits(1897, 511, 2.0))->toBe(4.82)
            ->and(LlmUsage::calculateCredits(0, 0, 1.0))->toBe(0.0);
    });

    it('returns monthly ledger entries filtered by month and excludes user-key or error rows', function () {
        [$user, $token] = userWithToken(['monthly_credits' => 500]);
        $conv = $user->conversations()->create(['title' => 'Ide Liburan']);

        LlmUsage::create([
            'user_id' => $user->id,
            'conversation_id' => $conv->id,
            'key_source' => 'platform',
            'provider' => 'OpenRouter',
            'model' => 'nvidia/nemotron:free',
            'input_tokens' => 1897,
            'output_tokens' => 511,
            'credits_used' => 2.41,
            'latency_ms' => 1200,
            'status' => 'complete',
            'created_at' => now('Asia/Jakarta')->startOfMonth()->addDays(2),
        ]);

        // Error and own-key rows must not appear in ledger or consume credits.
        LlmUsage::create([
            'user_id' => $user->id,
            'conversation_id' => $conv->id,
            'key_source' => 'user',
            'provider' => 'OpenRouter',
            'model' => 'custom/model',
            'input_tokens' => 3000,
            'output_tokens' => 500,
            'credits_used' => 0,
            'latency_ms' => 900,
            'status' => 'complete',
            'created_at' => now('Asia/Jakarta')->startOfMonth()->addDays(3),
        ]);

        // Previous month usage must stay isolated in that month.
        $prevMonth = now('Asia/Jakarta')->startOfMonth()->subMonth();
        $prevEntry = LlmUsage::create([
            'user_id' => $user->id,
            'conversation_id' => $conv->id,
            'key_source' => 'platform',
            'provider' => 'OpenRouter',
            'model' => 'nvidia/nemotron:free',
            'input_tokens' => 5000,
            'output_tokens' => 1000,
            'credits_used' => 6.00,
            'latency_ms' => 1500,
            'status' => 'complete',
        ]);
        $prevEntry->forceFill(['created_at' => $prevMonth->copy()->addDays(5)->utc()])->saveQuietly();

        $this->withToken($token)->getJson('/api/v1/me/credits')
            ->assertOk()
            ->assertJsonPath('monthly_limit', 500)
            ->assertJsonPath('used_in_month', 2.41)
            ->assertJsonPath('remaining', 497.59)
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.conversation_title', 'Ide Liburan')
            ->assertJsonPath('entries.0.credits_used', 2.41);

        $this->withToken($token)->getJson('/api/v1/me/credits?month='.$prevMonth->format('Y-m'))
            ->assertOk()
            ->assertJsonPath('used_in_month', 6)
            ->assertJsonCount(1, 'entries')
            ->assertJsonPath('entries.0.credits_used', 6);
    });
});
