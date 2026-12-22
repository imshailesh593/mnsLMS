<?php

namespace App\Http\Controllers\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam\BandTable;
use App\Models\Exam\ExamSeries;
use App\Models\Exam\ExamTest;
use App\Models\Exam\ExamType;
use App\Services\Exam\BandConverter;
use App\Services\Exam\TestImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminExamController extends Controller
{
    public function index()
    {
        $tests = ExamTest::with('examType')->withCount('sections')->orderByDesc('id')->paginate(25);
        $counts = DB::table('exam_attempts')->select('test_id', DB::raw('count(*) c'))->groupBy('test_id')->pluck('c', 'test_id');
        $series = ExamSeries::withCount('tests')->orderByDesc('id')->get();
        return view('admin.exam.index', compact('tests', 'counts', 'series'));
    }

    public function importForm()
    {
        return view('admin.exam.import', ['types' => ExamType::all()]);
    }

    public function import(Request $request, TestImporter $importer)
    {
        $request->validate(['json' => 'nullable|string|max:2000000', 'file' => 'nullable|file|mimetypes:application/json,text/plain|max:4096']);
        $raw = $request->hasFile('file') ? file_get_contents($request->file('file')->getRealPath()) : (string) $request->input('json');
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return back()->withInput()->with('error', 'Invalid JSON: ' . json_last_error_msg());
        }
        try {
            $test = $importer->import($data, auth()->id());
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        return redirect()->route('admin.exam.index')->with('success', "Imported '{$test->title}' as draft. Review and publish.");
    }

    public function togglePublish(ExamTest $test)
    {
        $qCount = DB::table('exam_questions as q')->join('exam_groups as g', 'g.id', '=', 'q.group_id')
            ->join('exam_parts as p', 'p.id', '=', 'g.part_id')->join('exam_sections as s', 's.id', '=', 'p.section_id')
            ->where('s.test_id', $test->id)->count();
        if ($test->status !== 'published' && $qCount === 0) {
            return back()->with('error', 'Cannot publish a test without questions.');
        }
        $test->update(['status' => $test->status === 'published' ? 'draft' : 'published']);
        return back()->with('success', 'Status updated.');
    }

    public function setDifficulty(Request $request, ExamTest $test)
    {
        $data = $request->validate(['difficulty' => 'nullable|in:easy,medium,hard']);
        $test->forceFill(['difficulty' => $data['difficulty'] ?: null])->save();   // validated above
        return back()->with('success', 'Difficulty updated.');
    }

    public function destroy(ExamTest $test)
    {
        // published tests with attempts are immutable: unpublish instead
        if (DB::table('exam_attempts')->where('test_id', $test->id)->exists()) {
            return back()->with('error', 'This test has attempts. Unpublish it instead of deleting.');
        }
        $test->delete();
        return back()->with('success', 'Deleted.');
    }

    public function uploadAudio(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:mp3,wav,m4a,ogg|max:102400']);
        $file = $request->file('file');
        $name = Str::random(32) . '.' . $file->extension();
        Storage::disk('local')->putFileAs('exam_audio', $file, $name);
        return back()->with('success', 'Uploaded. Use this audio_path in your JSON: exam_audio/' . $name);
    }

    /* ----- series ----- */

    public function seriesCreate()
    {
        return view('admin.exam.series_form', ['types' => ExamType::all(), 'tests' => ExamTest::published()->orderBy('title')->get()]);
    }

    public function seriesStore(Request $request)
    {
        $d = $request->validate([
            'exam_type_id' => 'required|exists:exam_types,id', 'title' => 'required|string|max:200', 'description' => 'nullable|string|max:5000',
            'price' => 'required|numeric|min:0|max:1000000', 'discounted_price' => 'nullable|numeric|min:0|max:1000000',
            'validity_days' => 'required|integer|min:0|max:3650', 'test_ids' => 'required|array|min:1', 'test_ids.*' => 'exists:exam_tests,id',
        ]);
        DB::transaction(function () use ($d) {
            $series = ExamSeries::create([
                'exam_type_id' => $d['exam_type_id'], 'title' => $d['title'], 'slug' => Str::slug($d['title']) . '-' . Str::lower(Str::random(5)),
                'description' => $d['description'] ?? null, 'price' => $d['price'], 'discounted_price' => $d['discounted_price'] ?? null,
                'validity_days' => $d['validity_days'], 'status' => 'draft',
            ]);
            foreach (array_values($d['test_ids']) as $i => $tid) {
                DB::table('exam_series_items')->insert(['series_id' => $series->id, 'test_id' => $tid, 'position' => $i]);
            }
        });
        return redirect()->route('admin.exam.index')->with('success', 'Series created as draft.');
    }

    public function seriesToggle(ExamSeries $series)
    {
        $series->update(['status' => $series->status === 'published' ? 'draft' : 'published']);
        return back()->with('success', 'Series status updated.');
    }

    /* ----- band tables ----- */

    public function bands()
    {
        return view('admin.exam.bands', ['tables' => BandTable::orderBy('exam_code')->orderBy('skill')->get()]);
    }

    public function bandsUpdate(Request $request, BandTable $table)
    {
        $rows = json_decode((string) $request->input('rows'), true);
        if (!BandConverter::validateRows($rows)) {
            return back()->with('error', 'Rows must be a JSON list of {min,max,band}.');
        }
        $table->update(['rows' => $rows]);
        return back()->with('success', 'Band table saved.');
    }
}
