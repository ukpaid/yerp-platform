@php
    $reform = $this->record->load([
        'updates',
        'timelines',
        'documents',
        'recommendations',
        'reports',
    ]);

    $scoreColor = match (true) {
        $reform->overall_score >= 75 => 'emerald',
        $reform->overall_score >= 50 => 'amber',
        default => 'rose',
    };
@endphp

<x-filament-panels::page>
    <div class="space-y-6">

        {{-- HERO --}}
        <section class="rounded-3xl bg-gradient-to-br from-emerald-600 via-fuchsia-500 to-violet-700 p-8 text-white shadow-xl">
            <div class="flex flex-col gap-8 lg:flex-row lg:items-center lg:justify-between">
                <div class="max-w-3xl">
                    <p class="text-xs font-black uppercase tracking-[0.25em] text-white/75">
                        Reform Workspace
                    </p>

                    <h1 class="mt-3 text-4xl font-black tracking-tight md:text-5xl">
                        {{ $reform->title }}
                    </h1>

                    <p class="mt-4 text-lg text-white/85">
                        {{ $reform->summary ?? 'Track reform implementation, evidence, citizen reports, documents and recommendations from one workspace.' }}
                    </p>

                    <div class="mt-6 flex flex-wrap gap-3">
                        <span class="rounded-full bg-white/15 px-4 py-2 text-sm font-bold backdrop-blur">
                            {{ $reform->category }}
                        </span>
                        <span class="rounded-full bg-white/15 px-4 py-2 text-sm font-bold backdrop-blur">
                            Status: {{ $reform->status }}
                        </span>
                        <span class="rounded-full bg-white/15 px-4 py-2 text-sm font-bold backdrop-blur">
                            Priority: {{ $reform->priority }}
                        </span>
                    </div>
                </div>

                <div class="rounded-3xl bg-black/20 p-6 text-center backdrop-blur">
                    <div class="text-6xl font-black">
                        {{ $reform->overall_score }}%
                    </div>
                    <div class="mt-2 text-sm font-black uppercase tracking-widest text-white/70">
                        Implementation Score
                    </div>
                </div>
            </div>
        </section>

        {{-- KPI CARDS --}}
        <section class="grid gap-4 md:grid-cols-4">
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
                <p class="text-sm font-bold text-gray-500">Progress Updates</p>
                <h2 class="mt-2 text-3xl font-black">{{ $reform->updates->count() }}</h2>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
                <p class="text-sm font-bold text-gray-500">Timeline Milestones</p>
                <h2 class="mt-2 text-3xl font-black">{{ $reform->timelines->count() }}</h2>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
                <p class="text-sm font-bold text-gray-500">Documents</p>
                <h2 class="mt-2 text-3xl font-black">{{ $reform->documents->count() }}</h2>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
                <p class="text-sm font-bold text-gray-500">Citizen Reports</p>
                <h2 class="mt-2 text-3xl font-black">{{ $reform->reports->count() }}</h2>
            </div>
        </section>

        {{-- MAIN GRID --}}
        <section class="grid gap-6 xl:grid-cols-3">

            {{-- LEFT: OVERVIEW + UPDATES --}}
            <div class="space-y-6 xl:col-span-2">

                <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
                    <h2 class="text-xl font-black">Reform Overview</h2>

                    <div class="mt-5 grid gap-5 md:grid-cols-2">
                        <div>
                            <h3 class="font-black text-emerald-600">What changed?</h3>
                            <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                                {{ $reform->what_changed ?? 'No entry yet.' }}
                            </p>
                        </div>

                        <div>
                            <h3 class="font-black text-emerald-600">Why it matters</h3>
                            <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                                {{ $reform->why_it_matters ?? 'No entry yet.' }}
                            </p>
                        </div>

                        <div>
                            <h3 class="font-black text-emerald-600">Youth impact</h3>
                            <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                                {{ $reform->youth_impact ?? 'No entry yet.' }}
                            </p>
                        </div>

                        <div>
                            <h3 class="font-black text-emerald-600">YERP position</h3>
                            <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                                {{ $reform->yerp_position ?? 'No entry yet.' }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-black">Latest Progress Updates</h2>
                        <a href="{{ route('filament.admin.resources.reforms.edit', $reform) }}" class="text-sm font-bold text-emerald-500">
                            Manage →
                        </a>
                    </div>

                    <div class="mt-5 space-y-4">
                        @forelse($reform->updates->sortByDesc('update_date')->take(6) as $update)
                            <div class="rounded-2xl border border-gray-200 p-4 dark:border-gray-700">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <h3 class="font-black">{{ $update->title }}</h3>
                                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-700">
                                        {{ $update->status }}
                                    </span>
                                </div>

                                <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                                    {{ $update->description }}
                                </p>

                                <p class="mt-3 text-xs font-bold text-gray-500">
                                    {{ $update->update_date }} @if($update->score) • Score: {{ $update->score }}% @endif
                                </p>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">No progress updates yet.</p>
                        @endforelse
                    </div>
                </div>

            </div>

            {{-- RIGHT: TIMELINE --}}
            <div class="space-y-6">

                <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
                    <h2 class="text-xl font-black">Implementation Timeline</h2>

                    <div class="mt-6 space-y-5">
                        @forelse($reform->timelines->sortBy('sort_order') as $item)
                            <div class="relative border-l-4 border-emerald-500 pl-5">
                                <h3 class="font-black">{{ $item->milestone_title }}</h3>
                                <p class="mt-1 text-xs font-bold text-gray-500">
                                    {{ $item->milestone_date ?? 'No date set' }}
                                </p>

                                <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                                    {{ $item->milestone_description }}
                                </p>

                                <span class="mt-3 inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-700">
                                    {{ $item->milestone_status }}
                                </span>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">No timeline milestones yet.</p>
                        @endforelse
                    </div>
                </div>

                <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
                    <h2 class="text-xl font-black">Citizen Evidence</h2>

                    <div class="mt-5 space-y-3">
                        @forelse($reform->reports->take(5) as $report)
                            <div class="rounded-xl border border-gray-200 p-3 dark:border-gray-700">
                                <div class="flex items-center justify-between gap-3">
                                    <strong>{{ $report->reference }}</strong>
                                    <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-black text-blue-700">
                                        {{ $report->severity }}
                                    </span>
                                </div>

                                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                                    {{ Str::limit($report->description, 80) }}
                                </p>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">No citizen reports linked yet.</p>
                        @endforelse
                    </div>
                </div>

            </div>
        </section>

        {{-- DOCUMENTS + RECOMMENDATIONS --}}
        <section class="grid gap-6 lg:grid-cols-2">

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
                <h2 class="text-xl font-black">Supporting Documents</h2>

                <div class="mt-5 space-y-3">
                    @forelse($reform->documents as $doc)
                        <div class="flex items-center justify-between rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                            <div>
                                <strong>{{ $doc->title }}</strong>
                                <p class="text-sm text-gray-500">{{ $doc->document_type }}</p>
                            </div>

                            @if($doc->source_url)
                                <a href="{{ $doc->source_url }}" target="_blank" class="text-sm font-black text-emerald-500">
                                    Open →
                                </a>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No documents uploaded yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900">
                <h2 class="text-xl font-black">YERP Recommendations</h2>

                <div class="mt-5 space-y-3">
                    @forelse($reform->recommendations as $rec)
                        <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                            <p class="text-sm leading-6">{{ $rec->recommendation }}</p>

                            <div class="mt-3 flex flex-wrap gap-2">
                                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-black text-amber-700">
                                    {{ $rec->priority }}
                                </span>

                                <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-black text-gray-700">
                                    {{ $rec->status }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No recommendations yet.</p>
                    @endforelse
                </div>
            </div>

        </section>

    </div>
</x-filament-panels::page>
