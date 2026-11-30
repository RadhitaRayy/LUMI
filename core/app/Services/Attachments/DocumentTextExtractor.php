<?php

namespace App\Services\Attachments;

use Smalot\PdfParser\Parser;
use Throwable;

/**
 * Extracts bounded plain text from uploaded documents (PDF, TXT, MD, CSV, JSON)
 * so any LLM can read them reliably without requiring native binary file support.
 */
class DocumentTextExtractor
{
    public const MAX_CHARS = 24000;

    public function extract(string $absolutePath, string $mimeType, string $extension): ?string
    {
        $ext = strtolower($extension);

        try {
            if ($ext === 'pdf' || $mimeType === 'application/pdf') {
                $parser = new Parser;
                $pdf = $parser->parseFile($absolutePath);
                $text = $pdf->getText();
            } elseif (in_array($ext, ['txt', 'md', 'csv', 'json', 'log'], true) || str_starts_with($mimeType, 'text/')) {
                $text = (string) file_get_contents($absolutePath);
            } else {
                return null;
            }
        } catch (Throwable) {
            return null;
        }

        $clean = str_replace("\0", '', $text);
        $clean = preg_replace("/\r\n?/", "\n", $clean) ?? $clean;
        $clean = preg_replace("/\n{3,}/", "\n\n", $clean) ?? $clean;
        $clean = trim($clean);

        if ($clean === '') {
            return null;
        }

        if (mb_strlen($clean) > self::MAX_CHARS) {
            $clean = mb_substr($clean, 0, self::MAX_CHARS)."\n…(truncated)";
        }

        return $clean;
    }
}
