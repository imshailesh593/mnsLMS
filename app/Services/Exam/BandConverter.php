<?php

namespace App\Services\Exam;

/** Raw score -> band using a table of rows [{min,max,band}]. Pure; unit tested. */
class BandConverter
{
    public static function convert(array $rows, float $raw): ?float
    {
        $r = (int) floor($raw + 1e-9);
        foreach ($rows as $row) {
            if (isset($row['min'], $row['max'], $row['band']) && $r >= $row['min'] && $r <= $row['max']) {
                return (float) $row['band'];
            }
        }
        // below the lowest row => lowest band listed; above the highest => highest
        if ($rows) {
            usort($rows, fn($a, $b) => $a['min'] <=> $b['min']);
            return $r < $rows[0]['min'] ? (float) $rows[0]['band'] : (float) end($rows)['band'];
        }
        return null;
    }

    /** IELTS overall: mean of skill bands rounded to nearest 0.5 (.25 -> .5, .75 -> next whole). */
    public static function ieltsOverall(array $bands): ?float
    {
        $bands = array_values(array_filter($bands, fn($b) => $b !== null));
        if (!$bands) {
            return null;
        }
        $mean = array_sum($bands) / count($bands);
        return floor($mean * 2 + 0.5 + 1e-9) / 2;
    }

    public static function validateRows($rows): bool
    {
        if (!is_array($rows) || !$rows) {
            return false;
        }
        foreach ($rows as $r) {
            if (!is_array($r) || !isset($r['min'], $r['max'], $r['band']) || !is_numeric($r['min']) || !is_numeric($r['max']) || !is_numeric($r['band'])
                || $r['min'] > $r['max'] || $r['band'] < 0 || $r['band'] > 90) {
                return false;
            }
        }
        return true;
    }
}
