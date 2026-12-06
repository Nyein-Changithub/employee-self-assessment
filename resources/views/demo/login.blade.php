@extends('layouts.app')
@section('title', 'Portfolio Demo - Sign in')
@section('content')
<section class="max-w-md mx-auto bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 space-y-5">
    <p class="text-xs font-semibold uppercase tracking-widest text-indigo-600">Interactive portfolio demo</p>
    <h1 class="text-2xl font-semibold">Explore assessment workflows</h1>
    <p class="text-sm text-slate-600">Open the admin dashboard, manage sample periods, questions, users and roles, then try a sample assessment. Changes stay in your temporary workspace; use fictional data only.</p>
    <form method="POST" action="{{ route('demo.login.attempt') }}" class="space-y-4">
        @csrf
        <div><label for="demo-email" class="block text-sm font-medium">Demo email</label><input id="demo-email" name="email" type="email" autocomplete="username" value="{{ old('email', \App\Http\Controllers\Demo\PortfolioDemoController::EMAIL) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-2 focus:outline-indigo-600"></div>
        <div><label for="demo-password" class="block text-sm font-medium">Demo password</label><input id="demo-password" name="password" type="password" autocomplete="current-password" value="{{ \App\Http\Controllers\Demo\PortfolioDemoController::PASSWORD }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-2 focus:outline-indigo-600"></div>
        @error('email')<p class="text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
        <button class="w-full min-h-11 rounded-lg bg-indigo-600 text-white font-semibold px-4 py-3 hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Open demo dashboard</button>
    </form>
    <p class="text-sm text-slate-600">Public access: <code>demo@example.com</code> / <code class="break-all">PortfolioDemo2026!</code></p>
    <a href="{{ route('admin.login') }}" class="text-sm text-indigo-700 underline">Back to application sign-in</a>
</section>
@endsection
