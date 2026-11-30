<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\LlmUsage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Returns the signed-in user's monthly credit balance and per-turn usage ledger. */
class CreditController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $tz = 'Asia/Jakarta';
        $monthCarbon = isset($data['month'])
            ? Carbon::parse($data['month'].'-01', $tz)->startOfMonth()
            : Carbon::now($tz)->startOfMonth();

        $periodStart = User::creditsPeriodStart($monthCarbon);
        $periodEnd = $periodStart->copy()->endOfMonth();

        $limit = $user->effectiveMonthlyCredits();
        $used = $user->platformCreditsUsedInMonth($periodStart);
        $remaining = round(max(0.0, $limit - $used), 2);

        $entries = LlmUsage::query()
            ->with('conversation:id,title')
            ->where('user_id', $user->id)
            ->where('key_source', 'platform')
            ->where('status', '!=', 'error')
            ->where('credits_used', '>', 0)
            ->whereBetween('created_at', [$periodStart->copy()->utc(), $periodEnd->copy()->utc()])
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (LlmUsage $u): array => [
                'id' => $u->id,
                'at' => $u->created_at?->toIso8601String(),
                'conversation_title' => $u->conversation?->title,
                'model' => $u->model,
                'input_tokens' => $u->input_tokens,
                'output_tokens' => $u->output_tokens,
                'credits_used' => round((float) $u->credits_used, 2),
            ])
            ->values()
            ->all();

        return response()->json([
            'month' => $periodStart->format('Y-m'),
            'period_start' => $periodStart->toDateString(),
            'monthly_limit' => $limit,
            'used_in_month' => $used,
            'remaining' => $remaining,
            'uses_own_key' => $user->activeAiKey() !== null,
            'entries' => $entries,
        ]);
    }
}
