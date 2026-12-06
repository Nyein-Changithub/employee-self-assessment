<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use App\Support\PortfolioDemoWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Fixture-only demo: never authenticates an application user or queries a model. */
class PortfolioDemoController extends Controller
{
    public const EMAIL = 'demo@example.com';

    public const PASSWORD = 'PortfolioDemo2026!'; // Deliberately public, limited to the fixture sandbox.

    public function loginForm(): View
    {
        return view('demo.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        if ($data['email'] !== self::EMAIL || ! hash_equals(self::PASSWORD, $data['password'])) {
            return back()->withErrors(['email' => 'Use the public demo credentials shown below.'])->onlyInput('email');
        }
        $request->session()->regenerate();
        $request->session()->put('portfolio_demo', true);

        return redirect()->route('demo.dashboard');
    }

    public function dashboard(Request $request): View|RedirectResponse
    {
        if (! $request->session()->get('portfolio_demo')) {
            return redirect()->route('demo.login');
        }

        $state = app(PortfolioDemoWorkspace::class)->read($request);

        return view('demo.dashboard', [
            'sample' => $state['visitor_submission']['answers'] ?? null,
            'questions' => $state['visitor_submission']['questions'] ?? array_column($state['questions'], 'question'),
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        if (! $request->session()->get('portfolio_demo')) {
            return redirect()->route('demo.login');
        }
        $workspace = app(PortfolioDemoWorkspace::class);
        $state = $workspace->read($request);
        if (isset($state['visitor_submission'])) {
            return redirect()->route('demo.assessment')->with('demo_notice', 'The sample is already submitted. Reset it to try again.');
        }
        $questions = $state['questions'];
        abort_if(count($questions) === 0, 422, 'Add a sample question in the dashboard first.');
        $data = $request->validate([
            'answers' => ['required', 'array', 'size:'.count($questions)],
            'answers.*' => ['required', 'string', 'max:300'],
        ]);
        // Keep answers out of the session cookie: only the workspace key lives there.
        $request->session()->put('portfolio_demo_submission', true);
        $workspace->change($request, function ($state) use ($data, $questions) {
            $state['submissions'] = array_slice($state['submissions'], -19);
            $state['submissions'][] = ['id' => bin2hex(random_bytes(6)), 'name' => 'Demo visitor', 'answers' => array_values($data['answers'])];
            $state['visitor_submission'] = ['answers' => array_values($data['answers']), 'questions' => array_column($questions, 'question')];

            return $state;
        });

        return redirect()->route('demo.assessment')->with('demo_notice', 'Sample submitted. Review it in the dashboard.');
    }

    public function reset(Request $request): RedirectResponse
    {
        if (! $request->session()->get('portfolio_demo')) {
            return redirect()->route('demo.login');
        }
        app(PortfolioDemoWorkspace::class)->change($request, function ($state) {
            unset($state['visitor_submission']);

            return $state;
        });
        $request->session()->forget(['portfolio_demo_submission', 'portfolio_demo_questions']);

        return redirect()->route('demo.assessment');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['portfolio_demo', 'portfolio_demo_submission', 'portfolio_demo_questions', 'portfolio_demo_workspace']);
        $request->session()->regenerate();

        return redirect()->route('demo.login');
    }
}
