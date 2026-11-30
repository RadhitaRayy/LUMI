<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $limit = $this->effectiveMonthlyCredits();
        $used = $this->platformCreditsUsedInMonth();
        $remaining = round(max(0.0, $limit - $used), 2);
        $periodStart = User::creditsPeriodStart()->toDateString();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'locale' => $this->locale,
            'email_verified' => $this->hasVerifiedEmail(),
            'role' => $this->role->value,
            'ai_key_source' => $this->activeAiKey() !== null ? 'user' : 'platform',
            // Monthly token-backed credits (1 credit = 1,000 tokens); only applies to platform key.
            'credits' => [
                'monthly_limit' => $limit,
                'used_this_month' => $used,
                'remaining' => $remaining,
                'period_start' => $periodStart,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
