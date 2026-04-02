<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meeting Agenda Bot</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 min-h-screen font-sans text-gray-800">

{{-- ── HEADER ── --}}
<header class="bg-blue-700 text-white">
    <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <svg class="w-6 h-6 text-blue-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
            <div>
                <h1 class="font-semibold text-base leading-tight">Meeting Agenda Bot</h1>
                <p class="text-blue-300 text-xs">Reduce unnecessary meetings</p>
            </div>
        </div>
        @if(count($updates) > 0)
        <form action="{{ route('meeting.clear') }}" method="POST">
            @csrf
            <button onclick="return confirm('Clear all updates?')"
                class="text-xs text-blue-200 hover:text-white border border-blue-500 hover:border-white px-3 py-1.5 rounded-lg transition-colors">
                Clear All
            </button>
        </form>
        @endif
    </div>
</header>

<main class="max-w-6xl mx-auto px-6 py-6 space-y-5">

    {{-- Flash --}}
    @if(session('success'))
    <div id="flash" class="flex items-center justify-between bg-blue-50 border border-blue-200 text-blue-800 text-sm px-4 py-2.5 rounded-lg">
        <span>{{ session('success') }}</span>
        <button onclick="this.parentElement.remove()" class="text-blue-400 hover:text-blue-700 ml-4">✕</button>
    </div>
    @endif
    @if(session('error'))
    <div id="flash" class="flex items-center justify-between bg-red-50 border border-red-200 text-red-700 text-sm px-4 py-2.5 rounded-lg">
        <span>{{ session('error') }}</span>
        <button onclick="this.parentElement.remove()" class="text-red-400 hover:text-red-700 ml-4">✕</button>
    </div>
    @endif

    {{-- ════════════════════════════════ --}}
    {{-- SECTION 1 · INPUT FORM          --}}
    {{-- ════════════════════════════════ --}}
    <section class="bg-white rounded-xl border border-gray-200 overflow-hidden">

        {{-- Tab bar --}}
        <div class="flex items-center justify-between border-b border-gray-100 px-5 py-2.5 bg-gray-50">
            <div class="flex gap-1">
                <button onclick="switchTab('manual')" id="tabManual" class="tab-btn active text-sm px-4 py-1.5 rounded-lg font-medium transition-colors">
                    Manual Entry
                </button>
                <button onclick="switchTab('template')" id="tabTemplate" class="tab-btn text-sm px-4 py-1.5 rounded-lg font-medium transition-colors">
                    Template CSV
                </button>
                <button onclick="switchTab('crossplatform')" id="tabCrossplatform" class="tab-btn text-sm px-4 py-1.5 rounded-lg font-medium transition-colors">
                    Cross-platform
                </button>
            </div>
            <button onclick="toggleForm()" class="text-xs text-gray-400 hover:text-gray-600 flex items-center gap-1">
                <span id="toggleLabel">Collapse</span>
                <svg id="toggleIcon" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                </svg>
            </button>
        </div>

        <div id="formWrap">

        {{-- ── Tab: Manual Entry ── --}}
        <div id="panelManual">
            <form action="{{ route('meeting.store') }}" method="POST" id="manualForm">
                @csrf
                <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- Row 1: Name + Date --}}
                    <div>
                        <label class="label">Name <span class="text-red-400">*</span></label>
                        <input type="text" name="name" value="{{ old('name', session('last_name','')) }}"
                            placeholder="Your name" autocomplete="name"
                            class="input @error('name') border-red-400 @enderror">
                        @error('name')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label">Date <span class="text-red-400">*</span></label>
                        <input type="date" name="date" value="{{ old('date', now()->toDateString()) }}"
                            class="input @error('date') border-red-400 @enderror">
                        @error('date')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    {{-- Row 2: Today + Planning --}}
                    <div>
                        <label class="label">Today's Work <span class="text-red-400">*</span></label>
                        <textarea name="today" rows="2" placeholder="What are you working on?"
                            class="input resize-none @error('today') border-red-400 @enderror">{{ old('today') }}</textarea>
                        @error('today')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="label">Planning <span class="text-red-400">*</span></label>
                        <textarea name="planning" rows="2" placeholder="What's next?"
                            class="input resize-none @error('planning') border-red-400 @enderror">{{ old('planning') }}</textarea>
                        @error('planning')<p class="err">{{ $message }}</p>@enderror
                    </div>
                    {{-- Row 3: Blockers full width --}}
                    <div class="md:col-span-2">
                        <div class="flex items-center justify-between mb-1">
                            <label class="label mb-0">Blockers</label>
                            <button type="button" onclick="document.getElementById('blockersInput').value='None'"
                                class="text-xs text-blue-600 hover:underline">+ No blockers</button>
                        </div>
                        <input type="text" name="blockers" id="blockersInput" value="{{ old('blockers') }}"
                            placeholder="e.g. Waiting for API credentials" class="input">
                    </div>
                </div>
                <div class="px-5 pb-4 flex justify-end gap-2">
                    <button type="reset" class="btn-ghost">Reset</button>
                    <button type="submit" class="btn-primary">Submit Update</button>
                </div>
            </form>
        </div>

        {{-- ── Tab: Template CSV ── --}}
        <div id="panelTemplate" class="hidden p-5 space-y-4">
            <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 text-xs space-y-2">
                <p class="font-semibold text-gray-700">Required columns</p>
                <div class="font-mono bg-white border border-gray-200 rounded px-3 py-2 text-gray-600 tracking-wide">
                    name, date, today, planning, blockers
                </div>
                <ul class="text-gray-500 space-y-0.5 pl-1">
                    <li>· <strong>name</strong>, <strong>today</strong>, <strong>planning</strong> — required</li>
                    <li>· <strong>date</strong> — optional, YYYY-MM-DD format</li>
                    <li>· <strong>blockers</strong> — optional, leave blank or "None"</li>
                    <li>· First row must be the header row</li>
                </ul>
                <a href="{{ route('meeting.template') }}"
                    class="inline-flex items-center gap-1 text-blue-600 hover:text-blue-800 font-semibold underline underline-offset-2">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Download template
                </a>
            </div>

            <form action="{{ route('meeting.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="import_mode" value="template">
                @include('partials.csv-dropzone', ['id' => 'tpl'])
                <div class="flex justify-end mt-3">
                    <button type="submit" id="importBtnTpl" disabled
                        class="btn-primary disabled:bg-gray-200 disabled:text-gray-400 disabled:cursor-not-allowed">
                        Import
                    </button>
                </div>
            </form>
        </div>

        {{-- ── Tab: Cross-platform ── --}}
        <div id="panelCrossplatform" class="hidden p-5 space-y-4">
            <div class="bg-blue-50 border border-blue-100 rounded-lg p-4 text-xs space-y-2.5">
                <p class="font-semibold text-blue-800 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.346.351A3.5 3.5 0 0012 18a3.5 3.5 0 00-2.626-1.178l-.345-.35z"/></svg>
                    AI auto-maps any CSV format
                </p>
                <p class="text-blue-600">Upload exports from any tool — AI reads the column structure and converts to standup updates automatically.</p>
                <div class="flex flex-wrap gap-1.5 pt-0.5">
                    @foreach(['GitHub','Jira','Trello','Linear','Notion','Asana','ClickUp','GitLab','Shortcut','Any CSV'] as $tool)
                    <span class="bg-white border border-blue-200 text-blue-700 px-2 py-0.5 rounded font-medium">{{ $tool }}</span>
                    @endforeach
                </div>
            </div>

            <form action="{{ route('meeting.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="import_mode" value="crossplatform">
                @include('partials.csv-dropzone', ['id' => 'xp'])
                <div class="flex justify-end mt-3">
                    <button type="submit" id="importBtnXp" disabled
                        class="btn-primary disabled:bg-gray-200 disabled:text-gray-400 disabled:cursor-not-allowed">
                        Import with AI
                    </button>
                </div>
            </form>
        </div>

        </div>{{-- /formWrap --}}
    </section>

    {{-- ════════════════════════════════ --}}
    {{-- SECTION 2 · TEAM UPDATES TABLE  --}}
    {{-- ════════════════════════════════ --}}
    <section class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        <div class="px-5 py-2.5 border-b border-gray-100 bg-gray-50 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="text-sm font-semibold text-gray-700">Team Updates</span>
                <span id="visibleCount" class="text-xs bg-blue-100 text-blue-700 font-semibold px-2 py-0.5 rounded-full">{{ count($updates) }}</span>

                @if(count($updates) > 0)
                <div class="flex gap-1" id="filterPills">
                    <button onclick="setFilter('all')" data-filter="all" class="pill active">All</button>
                    <button onclick="setFilter('blockers')" data-filter="blockers" class="pill">
                        Blockers
                        <span class="text-amber-600 ml-0.5">({{ collect($updates)->filter(fn($u) => $u['blockers'] && $u['blockers'] !== 'None')->count() }})</span>
                    </button>
                    <button onclick="setFilter('clean')" data-filter="clean" class="pill">No Blockers</button>
                </div>
                @endif
            </div>

            @if(count($updates) > 0)
            <div class="relative">
                <svg class="w-3.5 h-3.5 text-gray-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                <input type="text" oninput="applyFilters()" id="searchInput" placeholder="Search name…"
                    class="pl-8 pr-3 py-1.5 text-xs border border-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-300 w-36 transition">
            </div>
            @endif
        </div>

        @if(count($updates) > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="th w-8">
                            <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)"
                                class="w-3.5 h-3.5 rounded border-gray-300 text-blue-600 cursor-pointer">
                        </th>
                        <th class="th w-28">Name</th>
                        <th class="th w-24">Date</th>
                        <th class="th">Today</th>
                        <th class="th">Planning</th>
                        <th class="th w-44">Blockers</th>
                    </tr>
                </thead>
                <tbody id="tableBody" class="divide-y divide-gray-100">
                    @foreach($updates as $i => $u)
                    @php $hasBlocker = $u['blockers'] && $u['blockers'] !== 'None'; @endphp
                    <tr class="table-row hover:bg-blue-50/40 transition-colors cursor-pointer"
                        data-id="{{ $u['id'] }}"
                        data-name="{{ strtolower($u['name']) }}"
                        data-blocker="{{ $hasBlocker ? 'yes' : 'no' }}"
                        onclick="toggleRow(this)">
                        <td class="td" onclick="event.stopPropagation()">
                            <input type="checkbox" data-row-check value="{{ $u['id'] }}"
                                onchange="updateSelection()"
                                class="w-3.5 h-3.5 rounded border-gray-300 text-blue-600 cursor-pointer">
                        </td>
                        <td class="td">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-full bg-blue-100 text-blue-700 text-xs font-bold flex items-center justify-center shrink-0 select-none uppercase">
                                    {{ substr($u['name'], 0, 1) }}
                                </div>
                                <span class="font-medium text-xs text-gray-800">{{ $u['name'] }}</span>
                            </div>
                        </td>
                        <td class="td text-xs text-gray-500">
                            {{ !empty($u['date']) ? \Carbon\Carbon::parse($u['date'])->format('d M Y') : '—' }}
                        </td>
                        <td class="td text-xs text-gray-600 max-w-xs"><p class="line-clamp-2">{{ $u['today'] }}</p></td>
                        <td class="td text-xs text-gray-600 max-w-xs"><p class="line-clamp-2">{{ $u['planning'] }}</p></td>
                        <td class="td text-xs">
                            @if($hasBlocker)
                            <span class="inline-flex items-center gap-1 bg-amber-50 text-amber-700 border border-amber-200 rounded px-2 py-0.5 leading-relaxed">
                                <svg class="w-3 h-3 shrink-0 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
                                {{ $u['blockers'] }}
                            </span>
                            @else
                            <span class="text-green-600 flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                None
                            </span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <div id="emptyFilter" class="hidden py-8 text-center text-sm text-gray-400">No matching updates.</div>
        </div>
        @else
        <div class="py-10 text-center text-sm text-gray-400">
            No updates yet — fill in the form above.
        </div>
        @endif
    </section>

    {{-- ════════════════════════════════ --}}
    {{-- SECTION 3 · ANALYZE + RESULTS   --}}
    {{-- ════════════════════════════════ --}}
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-5">

        {{-- Analyze card --}}
        <div class="lg:col-span-1">
            <div class="bg-white rounded-xl border border-gray-200 p-5 h-full flex flex-col gap-5">
                <div>
                    <h2 class="font-semibold text-gray-800 mb-1">Generate Meeting Plan</h2>
                    <p class="text-xs text-gray-500">AI decides if a meeting is truly needed.</p>
                </div>

                @if(count($updates) > 0)
                <div class="grid grid-cols-2 gap-2 text-center text-xs">
                    <div class="bg-blue-50 rounded-lg py-2.5">
                        <div class="text-xl font-bold text-blue-700" id="statTotal">{{ count($updates) }}</div>
                        <div class="text-blue-500">Updates</div>
                    </div>
                    <div class="bg-amber-50 rounded-lg py-2.5">
                        <div class="text-xl font-bold text-amber-600">{{ collect($updates)->filter(fn($u) => $u['blockers'] && $u['blockers'] !== 'None')->count() }}</div>
                        <div class="text-amber-500">Blockers</div>
                    </div>
                </div>

                {{-- Selection status --}}
                <div id="selectionStatus" class="text-xs text-center text-gray-400 hidden">
                    <span id="selectionLabel"></span>
                    <button type="button" onclick="clearSelection()" class="text-blue-500 hover:underline ml-1">Clear</button>
                </div>
                @endif

                <form action="{{ route('meeting.analyze') }}" method="POST" id="analyzeForm" class="mt-auto">
                    @csrf
                    <div id="selectedInputs"></div>
                    <button type="submit" @if(!count($updates)) disabled @endif
                        id="analyzeBtn"
                        class="w-full btn-primary disabled:bg-gray-200 disabled:text-gray-400 disabled:cursor-not-allowed justify-center py-2.5 text-sm">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        <span id="analyzeBtnLabel">@if(!count($updates)) Add updates first @else Analyze All @endif</span>
                    </button>
                </form>
            </div>
        </div>

        {{-- Results --}}
        <div class="lg:col-span-3">
        @if($result)

            @if(!empty($result['parse_error']))
            <div class="bg-white rounded-xl border border-gray-200 p-5">
                <p class="text-sm text-gray-600 whitespace-pre-wrap">{{ $result['summary'] }}</p>
            </div>

            @elseif($result['meeting_needed'])
            {{-- ── MEETING NEEDED ── --}}
            <div class="bg-white rounded-xl border border-blue-200 overflow-hidden">

                {{-- Header bar --}}
                <div class="bg-blue-700 px-5 py-3.5 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-blue-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span class="text-white font-semibold">Meeting Required</span>
                    </div>
                    <div class="flex items-center gap-3">
                        @if($result['duration_minutes'])
                        <span class="text-xs text-blue-200">
                            <span class="text-white font-bold">{{ $result['duration_minutes'] }}</span> min
                        </span>
                        @endif
                        @isset($result['justification_score'])
                        <span class="bg-blue-800 text-white text-xs font-bold px-2.5 py-1 rounded-full">
                            Score {{ $result['justification_score'] }}/100
                        </span>
                        @endisset
                    </div>
                </div>

                <div class="p-5 space-y-5">

                    {{-- Summary --}}
                    @if(!empty($result['summary']))
                    <p class="text-xs text-gray-500 italic">{{ $result['summary'] }}</p>
                    @endif

                    {{-- ★ AGENDA — hero section ★ --}}
                    @if(!empty($result['agenda']))
                    <div>
                        <h3 class="section-heading">Agenda</h3>
                        <ol class="space-y-2 mt-2">
                            @foreach($result['agenda'] as $i => $entry)
                            @php
                                $item     = is_array($entry) ? ($entry['item'] ?? '') : $entry;
                                $priority = strtolower(is_array($entry) ? ($entry['priority'] ?? 'medium') : 'medium');
                                $badge = match($priority) {
                                    'high'  => ['bg-red-100 text-red-700 border-red-200',   'High'],
                                    'low'   => ['bg-gray-100 text-gray-500 border-gray-200', 'Low'],
                                    default => ['bg-amber-100 text-amber-700 border-amber-200', 'Med'],
                                };
                            @endphp
                            <li class="flex items-start gap-3">
                                <span class="shrink-0 w-6 h-6 bg-blue-700 text-white text-xs font-bold rounded-full flex items-center justify-center mt-0.5">{{ $i + 1 }}</span>
                                <div class="flex items-start gap-2 flex-1 pt-0.5">
                                    <span class="text-sm font-medium text-gray-800 flex-1">{{ $item }}</span>
                                    <span class="shrink-0 text-xs font-semibold px-1.5 py-0.5 rounded border {{ $badge[0] }}">{{ $badge[1] }}</span>
                                </div>
                            </li>
                            @endforeach
                        </ol>
                    </div>
                    @endif

                    {{-- ★ PARTICIPANTS — hero section ★ --}}
                    @if(!empty($result['participants']))
                    <div>
                        <h3 class="section-heading">Participants</h3>
                        <div class="flex flex-wrap gap-2 mt-2">
                            @foreach($result['participants'] as $person)
                            <span class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-800 border border-blue-200 text-sm font-semibold px-3 py-1 rounded-full">
                                <span class="w-5 h-5 bg-blue-700 text-white text-xs font-bold rounded-full flex items-center justify-center uppercase shrink-0">{{ substr($person, 0, 1) }}</span>
                                {{ $person }}
                            </span>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- Divider --}}
                    <hr class="border-gray-100">

                    @if(!empty($result['expected_outcome']))
                    <div>
                        <h3 class="section-heading">Expected Outcome</h3>
                        <p class="mt-1.5 text-xs text-gray-700">{{ $result['expected_outcome'] }}</p>
                    </div>
                    @endif

                    {{-- Async --}}
                    @if(!empty($result['async_actions']))
                    <div>
                        <h3 class="section-heading">Async Actions</h3>
                        <ul class="mt-2 space-y-1">
                            @foreach($result['async_actions'] as $a)
                            <li class="flex items-start gap-1.5 text-xs text-gray-500">
                                <svg class="w-3.5 h-3.5 shrink-0 mt-0.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                {{ $a }}
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                </div>
            </div>

            @else
            {{-- ── NO MEETING ── --}}
            <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">

                <div class="bg-gray-700 px-5 py-3.5 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                        <span class="text-white font-semibold">No Meeting Needed</span>
                    </div>
                    @isset($result['justification_score'])
                    <span class="bg-gray-600 text-white text-xs font-bold px-2.5 py-1 rounded-full">
                        Score {{ $result['justification_score'] }}/100
                    </span>
                    @endisset
                </div>

                <div class="p-5 space-y-4">

                    @if(!empty($result['summary']))
                    <p class="text-xs text-gray-500 italic">{{ $result['summary'] }}</p>
                    @endif

                    {{-- Score bar --}}
                    @isset($result['justification_score'])
                    <div>
                        <div class="flex justify-between text-xs text-gray-400 mb-1">
                            <span>Justification Score</span>
                            <span class="font-semibold">{{ $result['justification_score'] }}/100</span>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-1.5">
                            <div class="h-1.5 rounded-full
                                @if($result['justification_score'] > 70) bg-red-400
                                @elseif($result['justification_score'] > 30) bg-amber-400
                                @else bg-green-400 @endif"
                                style="width:{{ $result['justification_score'] }}%"></div>
                        </div>
                    </div>
                    @endisset

                    {{-- Async actions --}}
                    @if(!empty($result['async_actions']))
                    <div>
                        <h3 class="section-heading">Async Actions</h3>
                        <ul class="mt-2 space-y-2">
                            @foreach($result['async_actions'] as $a)
                            <li class="flex items-start gap-2 text-sm text-gray-700 bg-gray-50 border border-gray-100 rounded-lg px-3 py-2">
                                <svg class="w-4 h-4 shrink-0 mt-0.5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                {{ $a }}
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                </div>
            </div>
            @endif

        @else
        <div class="bg-white rounded-xl border border-dashed border-gray-200 p-10 text-center h-full flex flex-col items-center justify-center gap-2">
            <svg class="w-10 h-10 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.346.351A3.5 3.5 0 0012 18a3.5 3.5 0 00-2.626-1.178l-.345-.35z"/></svg>
            <p class="text-sm text-gray-400">Submit updates then click <strong class="text-blue-600">Analyze Now</strong></p>
        </div>
        @endif
        </div>

    </div>{{-- /grid --}}
</main>

<footer class="text-center py-5 text-xs text-gray-400">
    Make meetings intentional · Powered by Claude AI
</footer>


<script>
    // ── Form collapse ─────────────────────────────────
    let collapsed = false;
    function toggleForm() {
        collapsed = !collapsed;
        document.getElementById('formWrap').style.display = collapsed ? 'none' : '';
        document.getElementById('toggleLabel').textContent = collapsed ? 'Expand' : 'Collapse';
        document.getElementById('toggleIcon').style.transform = collapsed ? 'rotate(180deg)' : '';
    }

    // ── Tab switch ────────────────────────────────────
    const TABS = ['manual', 'template', 'crossplatform'];
    function switchTab(t) {
        TABS.forEach(id => {
            document.getElementById('panel' + id.charAt(0).toUpperCase() + id.slice(1))
                    ?.classList.toggle('hidden', id !== t);
            document.getElementById('tab'   + id.charAt(0).toUpperCase() + id.slice(1))
                    ?.classList.toggle('active', id === t);
        });
    }

    // ── CSV file handling (per dropzone id prefix) ───
    function applyFile(file, id) {
        const input = document.getElementById('csvFile-' + id);
        try { const dt = new DataTransfer(); dt.items.add(file); input.files = dt.files; } catch(e) {}
        document.getElementById('dropIdle-'     + id).classList.add('hidden');
        document.getElementById('dropSelected-' + id).classList.remove('hidden');
        document.getElementById('csvFileName-'  + id).textContent = file.name;
        document.getElementById('importBtn'     + id.charAt(0).toUpperCase() + id.slice(1)).disabled = false;
    }
    function dropFile(e, id) {
        e.preventDefault();
        document.getElementById('dropZone-' + id).classList.remove('drag-over');
        if (e.dataTransfer.files[0]) applyFile(e.dataTransfer.files[0], id);
    }
    function pickFile(input, id) { if (input.files[0]) applyFile(input.files[0], id); }
    function clearCsv(id) {
        document.getElementById('csvFile-'      + id).value = '';
        document.getElementById('dropIdle-'     + id).classList.remove('hidden');
        document.getElementById('dropSelected-' + id).classList.add('hidden');
        document.getElementById('importBtn'     + id.charAt(0).toUpperCase() + id.slice(1)).disabled = true;
    }

    // ── Row selection ─────────────────────────────────
    function toggleRow(tr) {
        const cb = tr.querySelector('[data-row-check]');
        if (cb) { cb.checked = !cb.checked; updateSelection(); }
    }
    function toggleSelectAll(master) {
        document.querySelectorAll('#tableBody [data-row-check]').forEach(cb => {
            const row = cb.closest('tr');
            if (row.style.display !== 'none') cb.checked = master.checked;
        });
        updateSelection();
    }
    function updateSelection() {
        const checked = [...document.querySelectorAll('#tableBody [data-row-check]:checked')];
        const total   = document.querySelectorAll('#tableBody .table-row:not([style*="none"])').length;
        const inputs  = document.getElementById('selectedInputs');
        const status  = document.getElementById('selectionStatus');
        const label   = document.getElementById('selectionLabel');
        const btnLbl  = document.getElementById('analyzeBtnLabel');
        const master  = document.getElementById('selectAll');

        // Rebuild hidden inputs
        inputs.innerHTML = '';
        checked.forEach(cb => {
            const h = document.createElement('input');
            h.type = 'hidden'; h.name = 'selected_ids[]'; h.value = cb.value;
            inputs.appendChild(h);
        });

        // Update UI
        if (checked.length > 0 && checked.length < total) {
            status?.classList.remove('hidden');
            if (label) label.textContent = `${checked.length} of ${total} selected`;
            if (btnLbl) btnLbl.textContent = `Analyze ${checked.length} Selected`;
            if (master) master.indeterminate = true;
        } else {
            status?.classList.add('hidden');
            if (btnLbl) btnLbl.textContent = checked.length === 0 ? 'Analyze All' : `Analyze All (${total})`;
            if (master) { master.indeterminate = false; master.checked = checked.length === total && total > 0; }
        }
    }
    function clearSelection() {
        document.querySelectorAll('#tableBody [data-row-check]').forEach(cb => cb.checked = false);
        const master = document.getElementById('selectAll');
        if (master) { master.checked = false; master.indeterminate = false; }
        updateSelection();
    }

    // ── Table filter + search ─────────────────────────
    let activeFilter = 'all';
    function setFilter(f) {
        activeFilter = f;
        document.querySelectorAll('.pill').forEach(b => b.classList.toggle('active', b.dataset.filter === f));
        applyFilters();
    }
    function applyFilters() {
        const rows = document.querySelectorAll('#tableBody .table-row');
        const q = (document.getElementById('searchInput')?.value || '').toLowerCase();
        let n = 0;
        rows.forEach(r => {
            const ok = (!q || r.dataset.name.includes(q))
                && (activeFilter === 'all'
                    || (activeFilter === 'blockers' && r.dataset.blocker === 'yes')
                    || (activeFilter === 'clean'    && r.dataset.blocker === 'no'));
            r.style.display = ok ? '' : 'none';
            if (ok) n++;
        });
        const el = document.getElementById('visibleCount');
        if (el) el.textContent = n;
        const em = document.getElementById('emptyFilter');
        if (em) em.classList.toggle('hidden', n > 0);
    }

    // ── Auto open CSV tab on CSV error ────────────────
    @if(session('error') && str_contains(session('error',''),'CSV'))
    switchTab('csv');
    @endif

    // ── Auto-dismiss flash ────────────────────────────
    setTimeout(() => {
        const f = document.getElementById('flash');
        if (f) { f.style.transition='opacity .4s'; f.style.opacity='0'; setTimeout(()=>f.remove(),400); }
    }, 4000);
</script>

</body>
</html>
