@extends('layouts.app')
@section('title', 'Assessment Portfolio Demo')
@section('content')
<header class="flex flex-wrap items-start justify-between gap-4">
    <div><p class="text-xs font-bold tracking-widest uppercase text-indigo-600">Fictional sample workspace</p><h1 class="mt-2 text-2xl font-semibold">Assessment overview</h1><p class="mt-2 text-sm text-slate-600">Sample employee form. Submissions appear in your demo admin dashboard; no production data is accessed.</p></div>
    <a href="{{ route('demo.dashboard') }}" class="rounded-lg border border-indigo-300 px-4 py-2 text-indigo-700">Back to admin dashboard</a><form method="POST" action="{{ route('demo.logout') }}">@csrf<button class="rounded-lg border border-slate-300 px-4 py-2 hover:bg-white focus-visible:outline-2 focus-visible:outline-indigo-600">Exit demo</button></form>
</header>
<div class="grid sm:grid-cols-3 gap-4">
    @foreach(['Sample employee' => 'Alex Morgan', 'Sample department' => 'Product', 'Sample period' => 'Demo review'] as $label => $value)
    <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-xs text-slate-500 uppercase tracking-wide">{{ $label }}</p><p class="mt-2 font-semibold">{{ $value }}</p></div>
    @endforeach
</div>
@if(session('demo_notice'))<p role="status" class="rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('demo_notice') }}</p>@endif
<section class="rounded-2xl border border-slate-200 bg-white p-6">
    @if($sample)
        <h2 class="text-xl font-semibold">Sample submission - locked for review</h2>
        <dl class="mt-5 space-y-5">@foreach($questions as $index => $question)<div><dt class="font-medium">{{ $question }}</dt><dd class="mt-1 text-slate-600 whitespace-pre-wrap break-words">{{ $sample[$index] }}</dd></div>@endforeach</dl>
        <form method="POST" action="{{ route('demo.reset') }}" class="mt-6">@csrf<button class="rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Reset sample and try again</button></form>
    @else
        <h2 class="text-xl font-semibold">Try the sample form</h2><p class="mt-2 text-sm text-slate-600">Use fictional answers. This demo illustrates submission and review; the full repository contains database persistence, RBAC, bilingual forms, and exports.</p>
        <form method="POST" action="{{ route('demo.submit') }}" class="mt-5 space-y-5">@csrf
            @foreach($questions as $index => $question)
            <div><label for="answer-{{ $index }}" class="block font-medium">{{ $question }}</label><textarea id="answer-{{ $index }}" name="answers[{{ $index }}]" rows="3" maxlength="300" required class="mt-2 w-full rounded-lg border border-slate-300 p-3 focus:outline-2 focus:outline-indigo-600">{{ old('answers.'.$index) }}</textarea>@error('answers.'.$index)<p class="text-red-700 text-sm" role="alert">{{ $message }}</p>@enderror</div>
            @endforeach
            <button class="rounded-lg bg-indigo-600 px-5 py-3 text-white font-semibold hover:bg-indigo-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">Submit sample assessment</button>
        </form>
    @endif
</section>
@endsection
