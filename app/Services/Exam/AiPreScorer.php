<?php

namespace App\Services\Exam;

use App\Models\Exam\ExamEvaluation;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Optional Claude API pre-scorer.
 * Produces an "indicative" band, criterion breakdown, and feedback for trainer review.
 * Never sets official `band` or `status = 'marked'` — trainer sign-off is always required.
 */
class AiPreScorer
{
    public function isConfigured(): bool
    {
        return !empty(config('services.anthropic.key'));
    }

    public function preScore(ExamEvaluation $evaluation, string $prompt, string $candidateResponse): ExamEvaluation
    {
        $apiKey = (string) config('services.anthropic.key');
        if ($apiKey === '') {
            throw new RuntimeException('ANTHROPIC_API_KEY is not configured.');
        }

        $rubric = $evaluation->rubric;
        if (!Rubrics::exists($rubric)) {
            throw new RuntimeException("Unknown rubric: {$rubric}");
        }

        $def = Rubrics::DEFS[$rubric];
        $criteriaDesc = [];
        foreach ($def['criteria'] as $key => [$label, $max]) {
            $criteriaDesc[] = "\"{$key}\" ({$label}, 0 to {$max}, step {$def['step']})";
        }

        $system = 'You are an expert IELTS/OET examiner assistant. Return ONLY valid JSON with keys "scores" (object mapping each criterion key to a number) and "feedback" (concise constructive string under 1200 chars). Do not include markdown fences.';
        $userMsg = "Rubric: {$def['label']}\nCriteria: " . implode(', ', $criteriaDesc)
            . "\n\nTask prompt:\n" . strip_tags($prompt)
            . "\n\nCandidate response:\n" . $candidateResponse;

        $model = (string) config('services.anthropic.model', 'claude-sonnet-4-5');
        $res = Http::timeout(30)
            ->withHeaders([
                'x-api-key'         => $apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ])
            ->post('https://api.anthropic.com/v1/messages', [
                'model'      => $model,
                'max_tokens' => 800,
                'system'     => $system,
                'messages'   => [['role' => 'user', 'content' => $userMsg]],
            ]);

        if (!$res->successful()) {
            throw new RuntimeException('Claude API error: HTTP ' . $res->status());
        }

        $text = (string) data_get($res->json(), 'content.0.text', '');
        $text = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($text));
        $parsed = json_decode((string) $text, true);
        if (!is_array($parsed) || !is_array($parsed['scores'] ?? null)) {
            throw new RuntimeException('Claude API returned invalid JSON.');
        }

        $step = (float) $def['step'];
        $cleanScores = [];
        foreach ($def['criteria'] as $key => [$label, $max]) {
            $raw = (float) ($parsed['scores'][$key] ?? 0);
            $clamped = max(0.0, min((float) $max, $raw));
            $snapped = round($clamped / $step) * $step;
            $cleanScores[$key] = $snapped;
        }

        $band = Rubrics::compute($rubric, $cleanScores);
        $evaluation->forceFill([
            'ai_scores'       => $cleanScores,
            'ai_band'         => $band,
            'ai_feedback'     => mb_substr(trim((string) ($parsed['feedback'] ?? '')), 0, 2000),
            'ai_model'        => $model,
            'ai_generated_at' => now(),
        ])->save();

        return $evaluation->fresh();
    }
}
