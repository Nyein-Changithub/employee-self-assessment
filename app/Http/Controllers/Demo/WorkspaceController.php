<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use App\Support\PortfolioDemoWorkspace;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function __construct(private PortfolioDemoWorkspace $workspace) {}

    public function index(Request $request, string $table = 'dashboard')
    {
        if (! $request->session()->get('portfolio_demo')) {
            return redirect()->route('demo.login');
        }
        abort_unless($table === 'dashboard' || $table === 'submissions' || isset(PortfolioDemoWorkspace::TABLES[$table]), 404);
        $state = $this->workspace->read($request);

        return view('demo.admin', compact('state', 'table'));
    }

    public function save(Request $request, string $table)
    {
        if (! $request->session()->get('portfolio_demo')) {
            return redirect()->route('demo.login');
        }
        abort_unless(isset(PortfolioDemoWorkspace::TABLES[$table]), 404);
        $rules = ['id' => ['nullable', 'string', 'max:40']];
        foreach (PortfolioDemoWorkspace::TABLES[$table]['fields'] as $field) {
            $rules[$field] = ['required', 'string', 'max:200'];
        }
        if ($table === 'users') {
            $rules['email'][] = 'email';
        }
        $data = $request->validate($rules);
        $this->workspace->change($request, function ($state) use ($data, $table) {
            $id = $data['id'] ?? '';
            $rows = $state[$table];
            if ($id !== '') {
                $index = array_search($id, array_column($rows, 'id'), true);
                abort_if($index === false, 404);
                $rows[$index] = $data;
            } else {
                abort_if(count($rows) >= 20, 422, 'Demo limit reached. Delete a sample record or reset the workspace.');
                $rows[] = ['id' => bin2hex(random_bytes(6))] + $data;
            }
            $state[$table] = $rows;

            return $state;
        });

        return redirect()->route('demo.admin', ['table' => $table])->with('demo_notice', 'Sample record saved.');
    }

    public function delete(Request $request, string $table, string $id)
    {
        if (! $request->session()->get('portfolio_demo')) {
            return redirect()->route('demo.login');
        }
        abort_unless($table === 'submissions' || isset(PortfolioDemoWorkspace::TABLES[$table]), 404);
        $this->workspace->change($request, function ($state) use ($table, $id) {
            $state[$table] = array_values(array_filter($state[$table], fn ($row) => $row['id'] !== $id));

            return $state;
        });

        return redirect()->route('demo.admin', ['table' => $table])->with('demo_notice', 'Sample record deleted.');
    }

    public function reset(Request $request)
    {
        if (! $request->session()->get('portfolio_demo')) {
            return redirect()->route('demo.login');
        }
        $this->workspace->change($request, fn () => $this->workspace->seed());
        $request->session()->forget('portfolio_demo_submission');

        return redirect()->route('demo.dashboard')->with('demo_notice', 'Demo workspace reset.');
    }

    public function export(Request $request)
    {
        if (! $request->session()->get('portfolio_demo')) {
            return redirect()->route('demo.login');
        }
        $state = $this->workspace->read($request);

        return response()->streamDownload(function () use ($state) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Sample employee', 'Answers'], ',', '"', '');
            foreach ($state['submissions'] as $row) {
                // Prevent spreadsheet formula evaluation even in temporary demo data.
                $safe = fn ($text) => preg_match('/^[=+@\-\t\r]/', $text) ? "'".$text : $text;
                fputcsv($out, [$safe($row['name']), $safe(implode(' | ', $row['answers']))], ',', '"', '');
            }
            fclose($out);
        }, 'demo-assessments.csv', ['Content-Type' => 'text/csv']);
    }
}
