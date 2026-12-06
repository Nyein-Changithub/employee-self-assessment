@php
    $tables = \App\Support\PortfolioDemoWorkspace::TABLES;
    $label = $table === 'dashboard' ? 'Dashboard' : ($table === 'submissions' ? 'Submissions' : $tables[$table]['label']);
    $links = ['dashboard' => 'Dashboard', 'submissions' => 'Submissions'] + array_map(fn ($entry) => $entry['label'], $tables);
@endphp
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>{{ $label }} - Assessment Demo</title>@vite(['resources/css/app.css', 'resources/js/app.js'])</head>
<body class="bg-slate-100 text-slate-800 antialiased">
<div class="min-h-screen lg:grid lg:grid-cols-[240px_1fr]">
    <aside class="bg-slate-900 text-slate-200 p-5 lg:sticky lg:top-0 lg:h-screen lg:overflow-y-auto">
        <a href="{{ route('demo.dashboard') }}" class="block text-lg font-bold text-white">Assessment Admin</a><p class="mt-2 text-xs text-indigo-300">Your temporary demo workspace</p>
        <nav aria-label="Demo dashboard" class="mt-6 flex flex-wrap gap-2 lg:flex-col">
            @foreach($links as $key => $title)
            <a href="{{ route('demo.admin', ['table' => $key]) }}" @if($table === $key) aria-current="page" @endif class="rounded-lg px-3 py-2 text-sm focus-visible:outline-2 focus-visible:outline-indigo-300 {{ $table === $key ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800' }}">{{ $title }}</a>
            @endforeach
            <a href="{{ route('demo.assessment') }}" class="rounded-lg px-3 py-2 text-sm hover:bg-slate-800">Try employee form ↗</a>
        </nav>
        <form action="{{ route('demo.logout') }}" method="POST" class="mt-6">@csrf<button class="rounded-lg border border-slate-600 px-3 py-2 text-sm hover:bg-slate-800">Exit demo</button></form>
    </aside>
    <main class="min-w-0 p-4 sm:p-8 space-y-6">
        <header class="flex flex-wrap justify-between items-start gap-4"><div><p class="text-xs uppercase tracking-widest text-indigo-700 font-semibold">Editable sample data</p><h1 class="text-3xl font-semibold mt-2">{{ $label }}</h1></div><form action="{{ route('demo.workspace.reset') }}" method="POST">@csrf<button class="rounded-lg border border-slate-300 bg-white px-4 py-2 hover:bg-slate-50">Reset my workspace</button></form></header>
        <p class="rounded-xl border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-950">Create, edit, and delete fictional records here. This dashboard uses isolated temporary storage, never production employee data. Sample roles and permissions demonstrate management UI; they do not grant real application access. Data may reset after inactivity or a server restart.</p>
        @if(session('demo_notice'))<p role="status" class="rounded-lg bg-emerald-50 p-4 text-emerald-800">{{ session('demo_notice') }}</p>@endif
        @if($errors->any())<ul role="alert" class="rounded-lg bg-red-50 text-red-800 p-4">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
        @if($table === 'dashboard')
            <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">@foreach(['periods' => 'Periods', 'users' => 'Sample users', 'submissions' => 'Submissions', 'departments' => 'Departments'] as $key => $title)<a href="{{ route('demo.admin', ['table' => $key]) }}" class="rounded-xl border border-slate-200 bg-white p-5 hover:border-indigo-400"><p class="text-sm text-slate-500">{{ $title }}</p><strong class="block text-3xl mt-2">{{ count($state[$key]) }}</strong></a>@endforeach</div>
            <section class="rounded-xl border border-slate-200 bg-white p-6"><h2 class="text-xl font-semibold">Explore the complete demo workflow</h2><p class="mt-3 text-slate-600">Manage periods and questions, edit sample users and lookup lists, submit the employee form, review submissions, and export a CSV. Every change is limited to your workspace.</p><a href="{{ route('demo.assessment') }}" class="inline-block mt-5 rounded-lg bg-indigo-600 text-white px-4 py-3 hover:bg-indigo-700">Open employee form</a></section>
        @elseif($table === 'submissions')
            <a href="{{ route('demo.export') }}" class="inline-block rounded-lg bg-indigo-600 px-4 py-3 text-white hover:bg-indigo-700">Export sample CSV</a>
            @forelse($state['submissions'] as $row)<article class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="font-semibold">{{ $row['name'] }}</h2><ul class="mt-3 space-y-2 text-sm text-slate-600">@foreach($row['answers'] as $answer)<li class="whitespace-pre-wrap break-words">{{ $answer }}</li>@endforeach</ul><form action="{{ route('demo.admin.delete', ['table' => 'submissions', 'id' => $row['id']]) }}" method="POST" class="mt-4">@csrf<button class="text-red-700 underline">Delete sample submission</button></form></article>@empty<p>No sample submissions. Try the employee form.</p>@endforelse
        @else
            <details class="rounded-xl border border-slate-200 bg-white p-5" open><summary class="cursor-pointer font-semibold">Add {{ strtolower($label) }} record</summary><form method="POST" action="{{ route('demo.admin.save', ['table' => $table]) }}" class="grid sm:grid-cols-2 gap-4 mt-4">@csrf
            @foreach($tables[$table]['fields'] as $field)<div><label for="new-{{ $field }}" class="block text-sm font-medium">{{ ucfirst($field) }}</label><input id="new-{{ $field }}" name="{{ $field }}" maxlength="200" type="{{ $field === 'email' ? 'email' : 'text' }}" required class="mt-1 w-full min-w-0 rounded-lg border border-slate-300 p-2 focus:outline-2 focus:outline-indigo-600"></div>@endforeach
            <button class="rounded-lg bg-indigo-600 px-4 py-3 text-white hover:bg-indigo-700 sm:col-span-2">Create sample record</button></form></details>
            @forelse($state[$table] as $row)<article class="rounded-xl border border-slate-200 bg-white p-5"><form method="POST" action="{{ route('demo.admin.save', ['table' => $table]) }}" class="grid sm:grid-cols-2 gap-4">@csrf<input name="id" type="hidden" value="{{ $row['id'] }}">
            @foreach($tables[$table]['fields'] as $field)<div><label for="{{ $row['id'] }}-{{ $field }}" class="block text-sm font-medium">{{ ucfirst($field) }}</label><input id="{{ $row['id'] }}-{{ $field }}" name="{{ $field }}" maxlength="200" value="{{ $row[$field] }}" type="{{ $field === 'email' ? 'email' : 'text' }}" required class="mt-1 w-full min-w-0 rounded-lg border border-slate-300 p-2 focus:outline-2 focus:outline-indigo-600"></div>@endforeach
            <button class="rounded-lg border border-indigo-300 text-indigo-700 px-4 py-2 sm:col-span-2 hover:bg-indigo-50">Save changes</button></form><form method="POST" action="{{ route('demo.admin.delete', ['table' => $table, 'id' => $row['id']]) }}" class="mt-4">@csrf<button class="text-red-700 underline">Delete sample record</button></form></article>@empty<p>No records. Create a sample above.</p>@endforelse
        @endif
    </main>
</div>
</body></html>
