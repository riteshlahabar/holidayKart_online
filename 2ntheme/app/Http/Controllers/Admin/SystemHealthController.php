<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class SystemHealthController extends Controller
{
    public function index()
    {
        $result = $this->scan();

        return view('admin.system-health.index', $result);
    }

    public function fix(Request $request)
    {
        $request->validate([
            'tables' => 'required|array',
            'tables.*' => 'string',
        ]);

        $result = $this->scan();
        $fixed = [];
        $failed = [];

        foreach ($request->input('tables') as $table) {
            if (! isset($result['sql'][$table])) {
                continue;
            }

            try {
                DB::unprepared($result['sql'][$table]);
                $fixed[] = $table;
            } catch (\Throwable $e) {
                $failed[$table] = $e->getMessage();
            }
        }

        if (! empty($fixed)) {
            session()->flash('success', 'Created table(s): ' . implode(', ', $fixed));
        }

        if (! empty($failed)) {
            $msg = collect($failed)->map(fn ($m, $t) => "{$t} ({$m})")->implode('; ');
            session()->flash('error', 'Could not create: ' . $msg);
        }

        if (empty($fixed) && empty($failed)) {
            session()->flash('error', 'No matching missing tables were found to create.');
        }

        return redirect()->route('admin.system-health.index');
    }

    /**
     * Compare tables defined by migrations against what actually exists in the database,
     * and build the raw CREATE TABLE SQL for anything missing (without executing it).
     */
    private function scan(): array
    {
        $migrationsPath = database_path('migrations');

        $files = collect(File::exists($migrationsPath) ? File::files($migrationsPath) : [])
            ->filter(fn ($f) => $f->getExtension() === 'php')
            ->sortBy(fn ($f) => $f->getFilename())
            ->values();

        $expected = [];
        foreach ($files as $file) {
            $contents = File::get($file->getPathname());
            if (preg_match_all('/Schema::create\(\s*[\'"]([a-zA-Z0-9_]+)[\'"]/', $contents, $matches)) {
                foreach ($matches[1] as $table) {
                    $expected[$table] = $file->getPathname();
                }
            }
        }

        $present = [];
        $missing = [];
        $sql = [];

        foreach ($expected as $table => $path) {
            if (Schema::hasTable($table)) {
                $present[] = $table;
                continue;
            }

            $missing[] = $table;

            try {
                $migration = require $path;
                $queries = DB::pretend(function () use ($migration) {
                    $migration->up();
                });

                foreach ($queries as $q) {
                    $stmt = $q['query'] ?? '';
                    if (stripos($stmt, 'create table') !== false && stripos($stmt, "`{$table}`") !== false) {
                        $sql[$table] = rtrim(trim($stmt), ';') . ';';
                    }
                }
            } catch (\Throwable $e) {
                // Leave $sql[$table] unset; the view will note it couldn't be auto-generated.
            }
        }

        sort($present);
        sort($missing);

        return compact('present', 'missing', 'sql');
    }
}
