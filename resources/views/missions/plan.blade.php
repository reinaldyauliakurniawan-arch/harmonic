@php
    $today = $cal->today()->toDateString();
    $filters = array_filter(['level' => $q['level'] ?? null, 'team' => $q['team'] ?? null]);
@endphp
<x-app title="Mission plan" wide>
    <x-page-header title="Mission plan" description="This quarter and the next three side by side. Plan ahead, and check that every Annual Priority goal has Missions behind it.">
        <x-slot:actions><a href="{{ route('org.missions.create') }}" class="btn btn-primary">New Mission</a></x-slot:actions>
    </x-page-header>
    <x-errors />
    <div class="mb-4">
        @foreach (['list' => 'List', 'cascade' => 'Cascade', 'timeline' => 'Timeline'] as $k => $l)
            <a href="{{ route('org.missions.index', ['view' => $k] + $filters) }}" class="tab">{{ $l }}</a>
        @endforeach
        <span class="tab" aria-current="page">Plan</span>
    </div>
    <form method="GET" class="filters mb-6 border-b border-line pb-4" x-data="autoSubmit" @change="submit">
        <x-filter name="level" label="Level" :options="['' => 'All levels', 'company' => 'Company', 'team' => 'Team', 'personal' => 'Personal']" :value="$q['level'] ?? ''" />
        <x-filter name="team" label="Team" :options="['' => 'All teams'] + $teams" :value="$q['team'] ?? ''" />
        <button class="btn btn-sm btn-ghost" data-apply>Apply</button>
    </form>

    <section class="mb-10" aria-labelledby="plan-goals">
        <h2 id="plan-goals" class="heading">Annual Priority goals</h2>
        @if (! $goals)
            <p class="mt-1 text-ink-secondary">No goals in the published Annual Priority yet. Add them in <a class="link" href="{{ route('org.fundamentals.show') }}">the Fundamentals</a> to see which goals have Missions behind them.</p>
        @else
            <ul class="rows mt-2 max-w-3xl">
                @foreach ($goals as $goal)
                    @php $linked = $byGoal[$goal] ?? collect(); @endphp
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-1 py-2">
                        <span class="min-w-48 flex-1">{{ $goal }}</span>
                        @if ($linked->isEmpty())
                            <span class="text-small cell-off">No Mission yet</span>
                            <a class="link text-small" href="{{ route('org.missions.create', ['annual_goal' => $goal, 'quarter_start' => array_key_first($quarters)]) }}">Plan one</a>
                        @else
                            <span class="text-small text-ink-secondary">{{ $linked->count() }} {{ \Illuminate\Support\Str::plural('Mission', $linked->count()) }} in {{ $linked->sortBy("quarter_start")->map(fn ($m) => $cal->quarterLabel($m->quarter_start))->unique()->join(', ') }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
            @if ($unlinked)<p class="mt-2 text-small text-ink-secondary">{{ $unlinked }} {{ \Illuminate\Support\Str::plural('Mission', $unlinked) }} on this board {{ $unlinked === 1 ? "isn't" : "aren't" }} linked to a goal.</p>@endif
        @endif
    </section>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        @foreach ($quarters as $start => $label)
            @php $list = $columns[$start]; @endphp
            <section class="flex flex-col rounded-[12px] bg-field p-3" aria-labelledby="col-{{ $start }}">
                <h2 id="col-{{ $start }}" class="subheading mb-3 flex items-baseline justify-between gap-2"><span>{{ $label }}</span><span class="text-small font-normal text-ink-secondary">{{ $list->count() }}</span></h2>
                <div class="space-y-2">
                    @forelse ($list as $m)
                        <article class="rounded-[10px] bg-surface p-3 shadow-[var(--shadow-group)]">
                            <a href="{{ route('org.missions.show', $m) }}" class="block font-medium hover:underline">{{ $m->title }}</a>
                            @if ($m->annual_goal)<p class="mt-1 text-caption text-ink-secondary">Goal: {{ $m->annual_goal }}</p>@endif
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-small text-ink-secondary">
                                <x-avatar :member="$m->owner" />
                                <span>{{ ucfirst($m->level) }}@if ($m->team_seat_id), {{ $teams[$m->team_seat_id] ?? '' }}@endif</span>
                                @if ($start > $today)<span class="badge">Planned</span>@else<x-status :value="$m->status" />@endif
                                @if ($m->isOpen())
                                    @can('update', $m)
                                        <details class="ml-auto open:basis-full open:text-right">
                                            <summary class="icon-btn list-none" aria-label="Move {{ $m->title }} to another quarter"><x-icon name="ellipsis" /></summary>
                                            <div class="panel mt-1 w-full p-1 text-left">
                                                <p class="px-2 py-1 text-caption text-ink-muted">Move to</p>
                                                @foreach ($quarters as $to => $toLabel)
                                                    @continue($to === $start)
                                                    <form method="POST" action="{{ route('org.missions.quarter', $m) }}">@csrf<input type="hidden" name="quarter_start" value="{{ $to }}"><button class="menu-item w-full text-left">{{ $toLabel }}</button></form>
                                                @endforeach
                                            </div>
                                        </details>
                                    @endcan
                                @endif
                            </div>
                        </article>
                    @empty
                        <p class="px-1 text-small text-ink-secondary">Nothing planned yet.</p>
                    @endforelse
                </div>
                <a class="link mt-3 px-1 text-small" href="{{ route('org.missions.create', array_filter(['quarter_start' => $start, 'level' => $q['level'] ?? null, 'team_seat_id' => $q['team'] ?? null])) }}">Plan a Mission here</a>
            </section>
        @endforeach
    </div>
</x-app>
