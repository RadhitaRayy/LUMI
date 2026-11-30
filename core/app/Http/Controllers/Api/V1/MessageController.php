<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Services\Chat\ChatService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MessageController extends Controller
{
    /**
     * Send a message and stream the answer as Server-Sent Events.
     *
     * Events: message.start, delta, message.end, error.
     */
    public function store(Request $request, Conversation $conversation, ChatService $chat): StreamedResponse
    {
        abort_unless($conversation->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'content' => ['nullable', 'string', 'max:8000', 'required_without:attachment_ids'],
            'attachment_ids' => ['nullable', 'array', 'max:5'],
            'attachment_ids.*' => ['string', 'max:32'],
        ]);

        $content = trim((string) ($data['content'] ?? ''));
        /** @var list<string> $attachmentIds */
        $attachmentIds = array_values(array_filter(
            is_array($data['attachment_ids'] ?? null) ? $data['attachment_ids'] : [],
            fn ($id): bool => is_string($id) && trim($id) !== '',
        ));

        if ($content === '' && $attachmentIds === []) {
            throw ValidationException::withMessages([
                'content' => [__('Please type a message or attach a file.')],
            ]);
        }

        // Quota, model and message rows are settled before streaming, so failures are plain JSON.
        $turn = $chat->prepare($request->user(), $conversation, $content, $attachmentIds);

        return response()->stream(function () use ($chat, $turn) {
            ignore_user_abort(true); // always finish saving the answer
            // Free models can take well over PHP's default 30 s; the provider call itself times out
            // at 120 s (PrismChatDriver), which then ends the answer with an error instead of a fatal.
            set_time_limit(180);

            if (! app()->runningUnitTests()) {
                if (function_exists('ini_set')) {
                    @ini_set('zlib.output_compression', '0');
                    @ini_set('output_buffering', '0');
                }
                while (ob_get_level() > 0) {
                    @ob_end_flush();
                }
            }

            echo ": connected\n\n";
            flush();

            $chat->stream(
                $turn,
                function (string $event, array $data) {
                    echo "event: {$event}\n";
                    echo 'data: '.json_encode($data, JSON_UNESCAPED_UNICODE)."\n\n";
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                },
                fn () => connection_aborted() === 1,
            );
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
