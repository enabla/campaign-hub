<?php

namespace App\Services\AI;

use App\Models\TranslationGlossary;

class SwahiliTranslatorService
{
    public function __construct(private readonly LlmClient $llm) {}

    public function translate(string $englishText, string $context = 'Kenyan political manifesto and community updates'): string
    {
        $cleanText = LlmClient::sanitizeText($englishText);

        $glossaryLines = TranslationGlossary::query()
            ->orderBy('term_en')
            ->get()
            ->map(function ($item): string {
                /** @var TranslationGlossary $item */
                $note = $item->context_note ? " ({$item->context_note})" : '';

                return "- \"{$item->term_en}\" => \"{$item->preferred_sw}\"{$note}";
            })
            ->implode("\n");

        if ($glossaryLines === '') {
            $glossaryLines = '- None defined.';
        }

        $systemPrompt = <<<PROMPT
You are a senior Kenyan political and agricultural translator producing natural, respectful Kiswahili Sanifu suitable for Kenyan citizens.
Context: {$context}.
Rules:
1. Preserve formatting, markdown, and line breaks.
2. Strictly apply the preferred glossary terms below whenever those concepts appear:
{$glossaryLines}
3. Return ONLY the translated Kiswahili text without commentary.
PROMPT;

        return $this->llm->chat([
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $cleanText],
        ], 0.2);
    }
}