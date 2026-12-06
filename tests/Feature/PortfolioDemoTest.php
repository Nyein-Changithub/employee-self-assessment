<?php

namespace Tests\Feature;

use App\Http\Controllers\Demo\PortfolioDemoController;
use App\Support\PortfolioDemoWorkspace;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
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
        $this->get('/demo')->assertOk()->assertSee('Assessment Admin')->assertSee('Dashboard');
        $this->get('/demo/assessment')->assertOk()->assertSee('Try the sample form');
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->post('/admin/departments', ['name_en' => 'Demo'])->assertRedirect('/admin/login');
        $answers = ['Sample delivery', 'Sample improvement', 'Sample support'];
        $this->post('/demo/submit', ['answers' => $answers])->assertRedirect('/demo/assessment')->assertSessionHas('portfolio_demo_submission', true);
        $this->get('/demo/assessment')->assertOk()->assertSee('Sample delivery')->assertSee('locked for review');
        $this->post('/demo/submit', ['answers' => ['Changed', 'Changed', 'Changed']])->assertSessionHas('portfolio_demo_submission', true);
        $this->post('/demo/reset')->assertRedirect('/demo/assessment')->assertSessionMissing('portfolio_demo_submission');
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
        $this->withSession(['portfolio_demo' => true])->post('/demo/submit', ['answers' => ['<script>alert(1)</script>', 'b', 'c']])->assertRedirect('/demo/assessment');
        $this->get('/demo/assessment')->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_demo_admin_can_manage_samples_export_and_reset_without_touching_real_auth(): void
    {
        $this->post('/demo/login', ['email' => PortfolioDemoController::EMAIL, 'password' => PortfolioDemoController::PASSWORD])->assertRedirect('/demo');
        foreach (PortfolioDemoWorkspace::TABLES as $table => $definition) {
            $this->get('/demo/admin/'.$table)->assertOk()->assertSee($definition['label']);
            $data = array_fill_keys($definition['fields'], 'Sample value');
            if ($table === 'users') {
                $data['email'] = 'sample@example.com';
            }
            $this->post('/demo/admin/'.$table.'/save', $data)->assertRedirect('/demo/admin/'.$table);
            $request = request();
            $state = app(PortfolioDemoWorkspace::class)->read($request);
            $row = end($state[$table]);
            $this->post('/demo/admin/'.$table.'/save', ['id' => $row['id']] + $data)->assertRedirect();
            $this->post('/demo/admin/'.$table.'/'.$row['id'].'/delete')->assertRedirect();
        }
        $this->get('/demo/export')->assertOk()->assertDownload('demo-assessments.csv');
        $this->post('/demo/workspace/reset')->assertRedirect('/demo');
        $this->get('/demo/admin/users')->assertSee('Alex Morgan');
        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/demo/admin/unknown')->assertNotFound();
    }

    public function test_demo_workspace_does_not_share_edits_between_visitors(): void
    {
        $first = Request::create('/demo');
        $one = new Store('demo-one', new ArraySessionHandler(120));
        $first->setLaravelSession($one);
        $second = Request::create('/demo');
        $two = new Store('demo-two', new ArraySessionHandler(120));
        $second->setLaravelSession($two);
        $store = app(PortfolioDemoWorkspace::class);
        $store->change($first, function ($state) {
            $state['departments'][0]['name'] = 'Visitor one';

            return $state;
        });
        $this->assertSame('Product', $store->read($second)['departments'][0]['name']);
        $this->assertSame('Visitor one', $store->read($first)['departments'][0]['name']);
    }
}
