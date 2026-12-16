<?php

namespace Tests\Unit\Exam;

use App\Services\Exam\BandConverter;
use App\Services\Exam\Scorer;
use PHPUnit\Framework\TestCase;

class ScorerTest extends TestCase
{
    public function test_tfng_is_case_and_space_insensitive(): void
    {
        $this->assertSame([1.0, true], Scorer::score('tfng', ['not given'], ' NOT   Given '));
        $this->assertSame([0.0, false], Scorer::score('tfng', ['true'], 'false'));
        $this->assertSame([0.0, false], Scorer::score('tfng', ['true'], null));
    }

    public function test_completion_variants_and_word_limit(): void
    {
        $this->assertSame([1.0, true], Scorer::score('completion', ['office', 'offices'], 'Offices.'));
        $this->assertSame([0.0, false], Scorer::score('completion', ['flowers'], 'lots of pretty flowers', 1.0, 2));
        $this->assertSame([1.0, true], Scorer::score('completion', ['wild flowers'], 'wild flowers', 1.0, 2));
        $this->assertSame([0.0, false], Scorer::score('completion', ['x'], ''));
    }

    public function test_mcq_multi_partial_credit_and_penalty(): void
    {
        $c = ['a', 'b'];
        $this->assertSame([2.0, true], Scorer::score('mcq_multi', $c, ['a', 'b'], 2.0));
        $this->assertSame([1.0, false], Scorer::score('mcq_multi', $c, ['a'], 2.0));
        $this->assertSame([0.0, false], Scorer::score('mcq_multi', $c, ['a', 'c'], 2.0));   // 1 right - 1 wrong
        $this->assertSame([0.0, false], Scorer::score('mcq_multi', $c, ['c', 'd'], 2.0));
    }

    public function test_human_marked_types_return_null(): void
    {
        $this->assertNull(Scorer::score('essay', [], 'text'));
        $this->assertFalse(Scorer::isAuto('speaking_prompt'));
    }

    public function test_band_conversion(): void
    {
        $rows = [['min' => 0, 'max' => 3, 'band' => 2], ['min' => 4, 'max' => 10, 'band' => 5], ['min' => 11, 'max' => 40, 'band' => 8]];
        $this->assertSame(5.0, BandConverter::convert($rows, 4.0));
        $this->assertSame(8.0, BandConverter::convert($rows, 40.0));
        $this->assertSame(8.0, BandConverter::convert($rows, 55.0));
        $this->assertSame(2.0, BandConverter::convert($rows, 3.9));
    }

    public function test_ielts_overall_rounding(): void
    {
        $this->assertSame(6.5, BandConverter::ieltsOverall([6.5, 6.5, 6.0, 7.0]));   // 6.5
        $this->assertSame(7.0, BandConverter::ieltsOverall([7.0, 6.5, 7.0, 7.0]));   // 6.875 -> 7.0
        $this->assertSame(6.5, BandConverter::ieltsOverall([6.0, 6.5, 6.5, 6.5]));   // 6.375 -> 6.5
        $this->assertSame(6.0, BandConverter::ieltsOverall([6.0, 6.0, 6.0, 6.5]));   // 6.125 -> 6.0
    }

    public function test_row_validation(): void
    {
        $this->assertTrue(BandConverter::validateRows([['min' => 0, 'max' => 3, 'band' => 2]]));
        $this->assertFalse(BandConverter::validateRows([['min' => 5, 'max' => 3, 'band' => 2]]));
        $this->assertFalse(BandConverter::validateRows([]));
    }
}
