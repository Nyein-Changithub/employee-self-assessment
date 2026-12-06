<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Visitor-specific temporary fixtures. Never uses the application database. */
class PortfolioDemoWorkspace
{
    public const TABLES = [
        'periods' => ['label' => 'Assessment Periods', 'fields' => ['title', 'status']],
        'questions' => ['label' => 'Questions', 'fields' => ['question', 'period']],
        'departments' => ['label' => 'Departments', 'fields' => ['name']],
        'positions' => ['label' => 'Positions', 'fields' => ['name']],
        'users' => ['label' => 'Users', 'fields' => ['name', 'email', 'role']],
        'roles' => ['label' => 'Roles', 'fields' => ['name', 'permissions']],
        'permissions' => ['label' => 'Permissions', 'fields' => ['name']],
    ];

    public function path(Request $request): string
    {
        $token = $request->session()->get('portfolio_demo_workspace');
        if (! is_string($token) || ! preg_match('/^[a-f0-9]{32}$/D', $token)) {
            $token = bin2hex(random_bytes(16));
            $request->session()->put('portfolio_demo_workspace', $token);
        }
        $directory = sys_get_temp_dir().'/nca-assessment-demo';
        if (! is_dir($directory)) {
            @mkdir($directory, 0700, true);
        }

        return $directory.'/'.$token.'.json';
    }

    public function read(Request $request): array
    {
        return $this->change($request, fn (array $state) => $state);
    }

    public function change(Request $request, callable $change): array
    {
        $path = $this->path($request);
        $file = fopen($path, 'c+');
        if (! $file || ! flock($file, LOCK_EX)) {
            abort(503, 'The temporary workspace is unavailable. Please retry.');
        }
        try {
            $state = json_decode(stream_get_contents($file), true);
            if (! is_array($state) || ($state['expires'] ?? 0) < time()) {
                $state = $this->seed();
            }
            $state = $change($state);
            rewind($file);
            ftruncate($file, 0);
            fwrite($file, json_encode($state, JSON_THROW_ON_ERROR));
            fflush($file);
            @chmod($path, 0600);
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }

        return $state;
    }

    public function seed(): array
    {
        return [
            'expires' => time() + 7200,
            'periods' => [['id' => '1', 'title' => 'Demo review', 'status' => 'Active']],
            'questions' => [
                ['id' => '1', 'question' => 'What went well this period?', 'period' => 'Demo review'],
                ['id' => '2', 'question' => 'What would you improve next?', 'period' => 'Demo review'],
                ['id' => '3', 'question' => 'What support would help you?', 'period' => 'Demo review'],
            ],
            'departments' => [['id' => '1', 'name' => 'Product']],
            'positions' => [['id' => '1', 'name' => 'Developer']],
            'users' => [['id' => '1', 'name' => 'Alex Morgan', 'email' => 'alex@example.com', 'role' => 'employee']],
            'roles' => [['id' => '1', 'name' => 'Reviewer', 'permissions' => 'dashboard.view, submissions.view']],
            'permissions' => [['id' => '1', 'name' => 'dashboard.view'], ['id' => '2', 'name' => 'submissions.view']],
            'submissions' => [['id' => 'sample', 'name' => 'Alex Morgan', 'answers' => ['Delivered sample work.', 'Improve planning.', 'More review time.']]],
        ];
    }
}
