<?php

namespace Database\Seeders;

use App\Models\Exam\BandTable;
use App\Models\Exam\ExamType;
use App\Services\Exam\TestImporter;
use Illuminate\Database\Seeder;

/** php artisan db:seed --class=ExamSeeder  (idempotent) */
class ExamSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([['ielts_academic', 'IELTS Academic'], ['ielts_general', 'IELTS General Training'], ['oet', 'OET'], ['pte', 'PTE Academic']] as [$code, $name]) {
            ExamType::firstOrCreate(['code' => $code], ['name' => $name, 'active' => true]);
        }

        // Official-style raw -> band conversions (40-question papers). Editable in Admin > Mock Tests > Band tables.
        $listening = [[39,40,9],[37,38,8.5],[35,36,8],[32,34,7.5],[30,31,7],[26,29,6.5],[23,25,6],[18,22,5.5],[16,17,5],[13,15,4.5],[10,12,4],[8,9,3.5],[6,7,3],[4,5,2.5],[0,3,2]];
        $readingAc = [[39,40,9],[37,38,8.5],[35,36,8],[33,34,7.5],[30,32,7],[27,29,6.5],[23,26,6],[19,22,5.5],[15,18,5],[13,14,4.5],[10,12,4],[8,9,3.5],[6,7,3],[4,5,2.5],[0,3,2]];
        $readingGt = [[40,40,9],[39,39,8.5],[37,38,8],[36,36,7.5],[34,35,7],[32,33,6.5],[30,31,6],[27,29,5.5],[23,26,5],[19,22,4.5],[15,18,4],[12,14,3.5],[9,11,3],[6,8,2.5],[0,5,2]];
        $rows = fn(array $t) => array_map(fn($r) => ['min' => $r[0], 'max' => $r[1], 'band' => $r[2]], $t);

        $oetLr = [[38,42,450],[34,37,400],[30,33,350],[25,29,300],[20,24,250],[15,19,200],[10,14,150],[0,9,100]];
        foreach ([
            ['ielts_academic', 'listening', 'IELTS Listening', $listening],
            ['ielts_general',  'listening', 'IELTS Listening', $listening],
            ['ielts_academic', 'reading',   'IELTS Academic Reading', $readingAc],
            ['ielts_general',  'reading',   'IELTS General Training Reading', $readingGt],
            ['oet',            'listening', 'OET Listening (indicative)', $oetLr],
            ['oet',            'reading',   'OET Reading (indicative)', $oetLr],
        ] as [$code, $skill, $name, $table]) {
            BandTable::firstOrCreate(['exam_code' => $code, 'skill' => $skill], ['name' => $name, 'rows' => $rows($table)]);
        }

        foreach (['ielts_reading_sample.json', 'ielts_writing_sample.json', 'ielts_speaking_sample.json'] as $file) {
            $path = base_path('docs/examples/' . $file);
            $data = is_file($path) ? json_decode(file_get_contents($path), true) : null;
            if ($data && !\App\Models\Exam\ExamTest::where('title', $data['title'])->exists()) {
                app(TestImporter::class)->import($data);
            }
        }
    }
}
