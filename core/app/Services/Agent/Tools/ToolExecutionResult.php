<?php

namespace App\Services\Agent\Tools;

use App\Models\Attachment;

/**
 * Outcome of running one agent tool.
 */
final readonly class ToolExecutionResult
{
    public function __construct(
        public bool $ok,
        public string $output,
        public string $summary,
        public ?Attachment $attachment = null,
        public float $extraCredits = 0.0,
    ) {}

    public static function ok(
        string $output,
        string $summary,
        ?Attachment $attachment = null,
        float $extraCredits = 0.0,
    ): self {
        return new self(true, $output, $summary, $attachment, $extraCredits);
    }

    public static function error(string $output, string $summary): self
    {
        return new self(false, $output, $summary);
    }
}
