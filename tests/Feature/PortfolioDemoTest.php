<?php

namespace Tests\Feature;

use App\Http\Controllers\Demo\PortfolioDemoController;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortfolioDemoTest extends TestCase
{
    public function test_demo_uses_session_fixtures_without_database_queries_or_admin_auth(): void
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });
        $this->get('/demo')->assertRedirect('/demo/login');
        $this->get('/demo/login')->assertOk()->assertSee('demo@example.com')->assertSee('PortfolioDemo2026!');
        $this->post('/demo/login', ['email' => PortfolioDemoController::EMAIL, 'password' => PortfolioDemoController::PASSWORD])
            ->assertRedirect('/demo')->assertSessionHas('portfolio_demo', true);
        $this->assertGuest();
        $this->get('/demo')->assertOk()->assertSee('Alex Morgan')->assertSee('Try the sample form');
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->post('/admin/departments', ['name_en' => 'Demo'])->assertRedirect('/admin/login');
        $answers = ['Sample delivery', 'Sample improvement', 'Sample support'];
        $this->post('/demo/submit', ['answers' => $answers])->assertRedirect('/demo')->assertSessionHas('portfolio_demo_submission', $answers);
        $this->get('/demo')->assertOk()->assertSee('Sample delivery')->assertSee('locked for review');
        $this->post('/demo/submit', ['answers' => ['Changed', 'Changed', 'Changed']])->assertSessionHas('portfolio_demo_submission', $answers);
        $this->post('/demo/reset')->assertRedirect('/demo')->assertSessionMissing('portfolio_demo_submission');
        $this->post('/demo/logout')->assertRedirect('/demo/login')->assertSessionMissing('portfolio_demo');
        $this->assertSame([], $queries, 'Demo must not access any application tables.');
    }

    public function test_invalid_demo_login_and_unauthenticated_submission_are_rejected(): void
    {
        $this->from('/demo/login')->post('/demo/login', ['email' => 'demo@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email')->assertSessionMissing('portfolio_demo');
        $this->post('/demo/submit', ['answers' => ['a', 'b', 'c']])->assertRedirect('/demo/login')->assertSessionMissing('portfolio_demo_submission');
    }

    public function test_demo_validates_and_escapes_sample_answers(): void
    {
        $this->withSession(['portfolio_demo' => true])->post('/demo/submit', ['answers' => ['a']])->assertSessionHasErrors('answers');
        $this->withSession(['portfolio_demo' => true])->post('/demo/submit', ['answers' => ['<script>alert(1)</script>', 'b', 'c']])->assertRedirect('/demo');
        $this->get('/demo')->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }
}
