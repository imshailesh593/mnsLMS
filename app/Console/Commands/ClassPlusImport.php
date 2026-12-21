<?php

namespace App\Console\Commands;

use App\Services\ClassPlus\ClassPlusImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * php artisan classplus:import {path=F:\Classplus} {--dry-run} {--only=table} {--fresh-local} {--report=file} {--instructor=ID}
 * Local use only. Sends no mail, SMS or notification.
 */
class ClassPlusImport extends Command
{
    protected $signature = 'classplus:import
        {path=F:\Classplus : Folder that contains IMPORT__classplus_export_v2.json}
        {--dry-run : Run everything inside a transaction and roll it back}
        {--only= : One table: ' . 'courses, folders, videos, documents, tests, questions, options, students, batches, enrolments, course_enrolments, results}
        {--fresh-local : Local DB only: first remove rows that carry a classplus_id (imported rows only)}
        {--instructor= : User id that owns the imported courses (default: first admin)}
        {--report= : Write a markdown report to this file}
        {--allow-nonlocal : Do not use. Refused unless the DB host is local}';

    protected $description = 'Import the ClassPlus export (courses, content, tests, students, enrolments) into this LMS';

    public function handle(): int
    {
        // no mail, SMS or notification can leave during an import
        config(['mail.default' => 'array', 'queue.default' => 'sync']);
        @ini_set('memory_limit', '2G');

        $host = (string) config('database.connections.' . config('database.default') . '.host');
        $local = in_array($host, ['127.0.0.1', 'localhost', '::1', ''], true) || config('database.default') === 'sqlite';
        if (!$local || app()->environment('production')) {
            $this->error("Refusing to run: DB host '$host' / env '" . app()->environment() . "' is not a local development database.");
            return self::FAILURE;
        }
        $db = (string) config('database.connections.' . config('database.default') . '.database');
        $this->info("Database: $db @ $host   dry-run: " . ($this->option('dry-run') ? 'yes' : 'no'));

        if ($this->option('fresh-local')) {
            if ($this->option('dry-run')) {
                $this->warn('--fresh-local ignored during --dry-run');
            } else {
                $this->freshLocal();
            }
        }

        $importer = new ClassPlusImporter(
            $this->argument('path'),
            (bool) $this->option('dry-run'),
            null,
            $this->option('instructor') ? (int) $this->option('instructor') : null,
        );
        $importer->withProgress(function (string $label, int $total) {
            $bar = $this->output->createProgressBar(max(1, $total));
            $bar->setFormat(" $label %current%/%max% [%bar%] %percent:3s%%");
            return new class($bar) {
                public function __construct(private $bar) {}
                public function advance() { $this->bar->advance(); }
                public function finish() { $this->bar->finish(); echo PHP_EOL; }
            };
        });

        try {
            $report = $importer->run($this->option('only') ?: null);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        $rows = [];
        foreach ($report as $stage => $r) {
            $rows[] = [$stage, $r['expected'], $r['created'], $r['updated'], $r['skipped']];
        }
        $this->table(['stage', 'expected', 'created', 'updated', 'skipped'], $rows);
        if ($this->option('report')) {
            file_put_contents($this->option('report'), $importer->markdown());
            $this->info('Report written: ' . $this->option('report'));
        }
        $this->info('Log: ' . storage_path('logs/classplus-import.log'));
        return self::SUCCESS;
    }

    /** removes only rows created by a previous import (they carry a classplus_id) */
    private function freshLocal(): void
    {
        $this->warn('--fresh-local: removing previously imported ClassPlus rows from the LOCAL database');
        foreach (['payment_histories', 'enrollments', 'exam_attempts', 'exam_questions', 'lessons', 'sections', 'batches', 'exam_tests', 'courses', 'users'] as $t) {
            if (\Schema::hasColumn($t, 'classplus_id')) {
                $n = DB::table($t)->whereNotNull('classplus_id')->delete();
                $this->line("  $t: $n removed");
            }
        }
    }
}
