<x-app title="Trends">
    <x-page-header title="Trends" description="How a team's rhythm moves over the last 13 finished weeks and the last five quarters." />
    @if (! $teams)
        <x-empty heading="No teams yet" text="Trends follow teams. Add seats in Winning Formation first." />
    @else
        <form method="GET" class="filters mb-6" x-data="autoSubmit" @change="submit"><x-filter name="team" label="Team" :options="$teams" :value="$team" /><button class="btn btn-sm btn-ghost" data-apply>Apply</button></form>

        <ul class="mb-10 grid grid-cols-2 gap-px overflow-hidden rounded-[12px] bg-line shadow-[var(--shadow-group)] md:grid-cols-4" aria-label="Last 13 weeks at a glance">
            @foreach ($figures as [$n, $unit, $label])
                <li class="flex flex-col gap-1 bg-surface px-4 py-4">
                    <span class="figure {{ $n === null ? 'text-ink-muted' : '' }}">{{ $n === null ? '–' : ($unit === '%' ? round($n).'%' : number_format($n, 1)) }}</span>
                    <span class="text-small text-ink-secondary">{{ $label }}</span>
                </li>
            @endforeach
        </ul>

        @php
            $charts = [
                ['metrics', 'Metrics on track', 'Share of entered metric values that met their goal, per week.', [['name' => 'On track', 'values' => $metricPct]], 0, 100, 'No metric values entered in these weeks.'],
                ['tasks', 'Tasks done on time', 'Tasks due that week and finished by their due date. Aim for 90%.', [['name' => 'On time', 'values' => $taskPct]], 0, 100, 'No tasks were due in these weeks.'],
                ['rating', 'Meeting rating', 'Average rating of each Weekly Meeting, from 1 to 10.', [['name' => 'Rating', 'values' => $rating]], 1, 10, 'No rated meetings in these weeks.'],
                ['problems', 'Problems raised and solved', 'When raised stays above solved, the queue keeps growing.', [['name' => 'Raised', 'values' => $raised], ['name' => 'Solved', 'values' => $solved]], 0, null, 'No problems raised or solved in these weeks.'],
            ];
        @endphp
        @foreach ($charts as [$key, $heading, $help, $series, $floor, $ceiling, $none])
            {{-- Problem counts are zero-filled, so only they need a non-zero check; 0% elsewhere is real data. --}}
            @php $has = collect($series)->flatMap(fn ($s) => $s['values'])->contains(fn ($v) => $key === 'problems' ? $v > 0 : $v !== null); @endphp
            <section class="mb-10" aria-labelledby="trend-{{ $key }}">
                <h2 id="trend-{{ $key }}" class="heading">{{ $heading }}</h2>
                <p class="mb-3 text-small text-ink-secondary">{{ $help }}</p>
                @if ($has)
                    <x-line-chart :labels="$labels" :series="$series" :floor="$floor" :ceiling="$ceiling" :summary="$heading.' over the last 13 finished weeks.'" />
                @else
                    <p class="text-ink-secondary">{{ $none }}</p>
                @endif
            </section>
        @endforeach

        <section aria-labelledby="trend-missions">
            <h2 id="trend-missions" class="heading">Missions by quarter</h2>
            <p class="mb-3 text-small text-ink-secondary">Team Missions plus the personal Missions of its members. The done rate counts closed Missions only.</p>
            <div class="relative overflow-x-auto">
                <table class="tbl min-w-[480px]">
                    <thead><tr><th scope="col">Quarter</th><th scope="col" class="text-right">Missions</th><th scope="col" class="text-right">Done</th><th scope="col" class="text-right">Not done</th><th scope="col" class="text-right">Still open</th><th scope="col" class="text-right">Done rate</th></tr></thead>
                    <tbody>
                        @foreach ($quarters as $q)
                            <tr><th scope="row" class="font-medium">{{ $q['label'] }}</th><td class="text-right tabular-nums">{{ $q['total'] }}</td><td class="text-right tabular-nums">{{ $q['done'] }}</td><td class="text-right tabular-nums">{{ $q['not_done'] }}</td><td class="text-right tabular-nums">{{ $q['open'] }}</td><td class="text-right tabular-nums">{{ $q['rate'] === null ? '–' : $q['rate'].'%' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-app>
