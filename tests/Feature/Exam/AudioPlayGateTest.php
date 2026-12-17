<?php

namespace Tests\Feature\Exam;

use App\Services\Exam\AudioPlayGate;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** Exam-mode audio plays once: window opens on the first request and closes after ~1.5x the audio length. */
class AudioPlayGateTest extends TestCase
{
    private string $wav;

    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('migrate', ['--path' => 'database/migrations/2026_12_26_000001_create_exam_audio_plays_table.php', '--force' => true]);
        // 10 s of 8 kHz 16-bit mono silence
        $data = str_repeat("\0", 160000);
        $hdr = 'RIFF' . pack('V', 36 + strlen($data)) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16) . 'data' . pack('V', strlen($data));
        $this->wav = tempnam(sys_get_temp_dir(), 'wav');
        file_put_contents($this->wav, $hdr . $data);
    }

    protected function tearDown(): void
    {
        @unlink($this->wav);
        parent::tearDown();
    }

    public function test_wav_duration_and_window(): void
    {
        $this->assertEqualsWithDelta(10.0, AudioPlayGate::durationSeconds($this->wav), 0.1);
        $this->assertSame(105, AudioPlayGate::windowSeconds($this->wav)); // 10*1.5 + 90
    }

    public function test_allowed_inside_window_refused_after_and_per_attempt(): void
    {
        $t0 = now();
        $this->assertTrue(AudioPlayGate::allowed(1, 7, $this->wav, $t0));
        $this->assertTrue(AudioPlayGate::allowed(1, 7, $this->wav, $t0->copy()->addSeconds(60)));   // range/buffering
        $this->assertFalse(AudioPlayGate::allowed(1, 7, $this->wav, $t0->copy()->addSeconds(200))); // replay later
        $this->assertTrue(AudioPlayGate::allowed(2, 7, $this->wav, $t0->copy()->addSeconds(200)));  // other attempt unaffected
        $this->assertTrue(AudioPlayGate::allowed(1, 8, $this->wav, $t0->copy()->addSeconds(200)));  // other part unaffected
    }

    public function test_mp3_duration_from_frame_header(): void
    {
        $f = base_path('storage/app/exam_audio/sample_listening_part1.mp3');
        if (!is_file($f)) $this->markTestSkipped('sample audio not present');
        $d = AudioPlayGate::durationSeconds($f);
        $this->assertGreaterThan(60, $d);
        $this->assertLessThan(200, $d);
    }
}
