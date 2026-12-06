<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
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

        return view('demo.dashboard', [
            'sample' => $request->session()->get('portfolio_demo_submission'),
            'questions' => self::questions(),
        ]);
    }

    public static function questions(): array
    {
        return ['What went well this period?', 'What would you improve next?', 'What support would help you?'];
    }

    public function submit(Request $request): RedirectResponse
    {
        if (! $request->session()->get('portfolio_demo')) {
            return redirect()->route('demo.login');
        }
        if ($request->session()->has('portfolio_demo_submission')) {
            return redirect()->route('demo.dashboard')->with('demo_notice', 'The sample is already submitted. Reset it to try again.');
        }
        $data = $request->validate([
            'answers' => ['required', 'array', 'size:3'],
            'answers.0' => ['required', 'string', 'max:300'],
            'answers.1' => ['required', 'string', 'max:300'],
            'answers.2' => ['required', 'string', 'max:300'],
        ]);
        // Only this browser session, never assessment tables or real employee records.
        $request->session()->put('portfolio_demo_submission', array_values($data['answers']));

        return redirect()->route('demo.dashboard')->with('demo_notice', 'Sample submitted in this browser session.');
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->session()->forget('portfolio_demo_submission');

        return redirect()->route('demo.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['portfolio_demo', 'portfolio_demo_submission']);
        $request->session()->regenerate();

        return redirect()->route('demo.login');
    }
}
