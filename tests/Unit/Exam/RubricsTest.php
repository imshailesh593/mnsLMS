<?php

namespace Tests\Unit\Exam;

use App\Services\Exam\Rubrics;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class RubricsTest extends TestCase
{
    public function test_ielts_task_band_rounding(): void
    {
        $s = ['task_response' => 6, 'coherence_cohesion' => 6.5, 'lexical_resource' => 6, 'grammatical_range' => 6]; // 6.125 -> 6.0
        $this->assertSame(6.0, Rubrics::compute('ielts_writing', $s));
        $s['grammatical_range'] = 7;                                                                              // 6.375 -> 6.5
        $this->assertSame(6.5, Rubrics::compute('ielts_writing', $s));
        $s = ['task_response' => 7, 'coherence_cohesion' => 7, 'lexical_resource' => 7, 'grammatical_range' => 6.5]; // 6.875 -> 7.0
        $this->assertSame(7.0, Rubrics::compute('ielts_writing', $s));
    }

    public function test_invalid_scores_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Rubrics::compute('ielts_writing', ['task_response' => 9.5, 'coherence_cohesion' => 6, 'lexical_resource' => 6, 'grammatical_range' => 6]);
    }

    public function test_missing_and_off_step_scores_rejected(): void
    {
        foreach ([['task_response' => 6], ['task_response' => 6.3, 'coherence_cohesion' => 6, 'lexical_resource' => 6, 'grammatical_range' => 6]] as $bad) {
            try { Rubrics::compute('ielts_writing', $bad); $this->fail('should throw'); } catch (InvalidArgumentException $e) { $this->assertTrue(true); }
        }
    }

    public function test_task2_counts_double(): void
    {
        $this->assertSame(6.5, Rubrics::weightedOverall([[6.0, 1], [7.0, 2]]));   // 6.667 -> 6.5
        $this->assertSame(7.0, Rubrics::weightedOverall([[7.0, 1], [7.0, 2]]));
        $this->assertNull(Rubrics::weightedOverall([[6.0, 1], [null, 2]]));
    }

    public function test_oet_scaled_score_in_tens(): void
    {
        $max = ['purpose' => 3, 'content' => 7, 'conciseness' => 7, 'genre' => 7, 'organisation' => 7, 'language' => 7];
        $this->assertSame(500.0, Rubrics::compute('oet_writing', $max));
        $mid = ['purpose' => 2, 'content' => 5, 'conciseness' => 5, 'genre' => 5, 'organisation' => 5, 'language' => 5];
        $this->assertSame(0.0, fmod(Rubrics::compute('oet_writing', $mid), 10.0));
    }

    public function test_word_count(): void
    {
        $this->assertSame(0, Rubrics::wordCount("  \n "));
        $this->assertSame(5, Rubrics::wordCount("One two\nthree   four five"));
    }
}
