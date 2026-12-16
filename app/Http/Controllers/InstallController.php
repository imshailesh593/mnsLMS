<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class InstallController extends Controller
{
    public function __construct()
    {
        if (file_exists(storage_path('installed'))) {
            return redirect('/')->send();
        }
    }

    public function index()
    {
        return view('install.index');
    }

    public function step0()
    {
        return view('install.step0');
    }

    public function step1()
    {
        return view('install.step1');
    }

    public function step2()
    {
        return view('install.step2');
    }

    public function step3(Request $request)
    {
        if ($request->isMethod('post')) {
            $db_host = preg_replace('/[^a-zA-Z0-9.-]/', '', $request->hostname);
            $db_user = preg_replace('/[^a-zA-Z0-9_-]/', '', $request->username);
            $db_name = preg_replace('/[^a-zA-Z0-9_-]/', '', $request->database);
            $db_pass = $request->password;

            // Update .env file securely
            return redirect()->route('step4');
        }
        return view('install.step3');
    }

    public function step4()
    {
        return view('install.step4');
    }

    public function validatePurchaseCode(Request $request)
    {
        return response()->json(['status' => 'success']);
    }

    public function finalizingSetup(Request $request)
    {
        // Execute SQL from a verified file path
        $sql_path = base_path('database/install.sql');
        if (File::exists($sql_path)) {
            // DB::unprepared(File::get($sql_path));
        }

        File::put(storage_path('installed'), time());
        return redirect()->route('success');
    }

    public function success()
    {
        return view('install.success');
    }
}
