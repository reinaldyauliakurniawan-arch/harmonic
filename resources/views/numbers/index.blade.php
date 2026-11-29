<x-app title="My Numbers">
    <x-page-header title="My Numbers" description="The metrics your seats own, for the week your team reviews in its next Weekly Meeting." />
    <x-errors />
    @if ($list->isEmpty() && $waiting->isNotEmpty())
        <x-empty heading="Nothing due this week" :text="'Next up: '.$waiting->map(fn ($m) => $m->name.' ('.strtolower(\App\Services\Metrics::frequencyLabel($m->frequency)).')')->join(', ').'.'" />
    @elseif ($list->isEmpty())
        <x-empty heading="You own no numbers yet" text="Every seat should own at least one number. Ask your team leader to add a metric for your seat." />
    @else
        <form method="POST" action="{{ route('org.numbers.store') }}" class="max-w-xl" novalidate>
            @csrf
            <div class="rows">
                @foreach ($list as $m)
                    @php $v = $values[$m->id] ?? null; $l = $last[$m->id] ?? null; $w = $weeks[$m->id]; @endphp
                    <div class="py-3">
                        <input type="hidden" name="weeks[{{ $m->id }}]" value="{{ $w->toDateString() }}">
                        <x-field :name="'values['.$m->id.']'" :label="$m->name" inputmode="decimal" autocomplete="off"
                            :value="$v ? rtrim(rtrim(number_format($v->value, $m->decimals, '.', ''), '0'), '.') : ''"
                            :help="'Week of '.\App\Services\Calendar::formatDate($w).'. Goal '.\App\Services\Metrics::goalLabel($m->operator, $m->goal_value, $m->goal_value_max, $m->unit, (int) $m->decimals, $currency).($l ? ', week before '.\App\Services\Metrics::format($l->value, $m->unit, (int) $m->decimals, $currency) : '').', '.$m->teamSeat?->teamLabel()" />
                        @if ($v)<p class="mt-1"><x-status :value="$v->status" /></p>@endif
                    </div>
                @endforeach
            </div>
            <button class="btn btn-primary mt-4 w-full sm:w-auto">Save numbers</button>
            @if ($waiting->isNotEmpty())<p class="help mt-3">Not due this week: {{ $waiting->pluck('name')->join(', ') }}.</p>@endif
        </form>
    @endif
</x-app>
