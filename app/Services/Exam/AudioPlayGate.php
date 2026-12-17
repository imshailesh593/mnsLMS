<?php

namespace App\Services\Exam;

use Illuminate\Support\Facades\DB;

/**
 * Server-side "plays once" for exam-mode audio. The first request for an attempt+part opens a
 * window of (audio length x 1.5 + 90s); requests inside it (range requests, buffering) are
 * served, anything later is refused. The player only sets the audio src when the student clicks Play.
 */
class AudioPlayGate
{
    public static function allowed(int $attemptId, int $partId, string $absPath, ?\DateTimeInterface $now = null): bool
    {
        $now = $now ? \Carbon\Carbon::instance($now) : now();
        DB::table('exam_audio_plays')->insertOrIgnore(['attempt_id' => $attemptId, 'part_id' => $partId, 'first_at' => $now]);
        $first = \Carbon\Carbon::parse(DB::table('exam_audio_plays')->where('attempt_id', $attemptId)->where('part_id', $partId)->value('first_at'));
        return $first->diffInSeconds($now, false) <= self::windowSeconds($absPath);
    }

    public static function windowSeconds(string $absPath): int
    {
        return (int) ceil(self::durationSeconds($absPath) * 1.5) + 90;
    }

    /** Estimated length: WAV header or first MP3 frame (CBR); otherwise a generous size-based guess. */
    public static function durationSeconds(string $path): float
    {
        $size = @filesize($path) ?: 0;
        $h = @file_get_contents($path, false, null, 0, 4096) ?: '';
        if (substr($h, 0, 4) === 'RIFF' && strlen($h) >= 44) {
            $byteRate = unpack('V', substr($h, 28, 4))[1] ?? 0;
            if ($byteRate > 0) return max(1, ($size - 44) / $byteRate);
        }
        $off = 0;
        if (substr($h, 0, 3) === 'ID3' && strlen($h) >= 10) { // skip ID3v2 tag
            $off = 10 + ((ord($h[6]) & 0x7f) << 21 | (ord($h[7]) & 0x7f) << 14 | (ord($h[8]) & 0x7f) << 7 | (ord($h[9]) & 0x7f));
            $h = @file_get_contents($path, false, null, $off, 4096) ?: '';
        }
        $br = [[0,32,40,48,56,64,80,96,112,128,160,192,224,256,320], [0,8,16,24,32,40,48,56,64,80,96,112,128,144,160]];
        for ($i = 0; $i + 4 <= strlen($h); $i++) {
            if (ord($h[$i]) === 0xFF && (ord($h[$i + 1]) & 0xE0) === 0xE0) {
                $ver = (ord($h[$i + 1]) >> 3) & 3;           // 3 = MPEG1
                $idx = (ord($h[$i + 2]) >> 4) & 0xF;
                $kbps = $br[$ver === 3 ? 0 : 1][$idx] ?? 0;
                if ($kbps > 0) return max(1, ($size - $off) * 8 / ($kbps * 1000));
            }
        }
        return max(60, $size * 8 / 32000); // unknown format: assume 32 kbps
    }
}
