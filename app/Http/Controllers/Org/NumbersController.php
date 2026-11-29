<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Controller;
use App\Models\Metric;
use App\Models\MetricValue;
use App\Services\Access;
use App\Services\Metrics;
use App\Services\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The Numbers: my metrics and one form for the week the team reviews next (PRD N-01). */
class NumbersController extends Controller
{
    public function index(Access $access, Metrics $metrics, Tenant $tenant)
    {
        $this->authorize('view', $tenant->organization);
        $seats = $access->formation()->seatIdsHeldBy($access->id());
        $list = Metric::whereIn('owner_seat_id', $seats ?: [0])->whereNull('archived_at')->with('teamSeat')->orderBy('team_seat_id')->orderBy('sort_order')->get();
        $weeks = $list->mapWithKeys(fn ($m) => [$m->id => $metrics->entryWeek($m)]);
        $waiting = $list->reject(fn ($m) => $metrics->isDue($m, $weeks[$m->id]));
        $list = $list->filter(fn ($m) => $metrics->isDue($m, $weeks[$m->id]))->values();
        $all = MetricValue::whereIn('metric_id', $list->pluck('id'))
            ->whereIn('week_start', $weeks->flatMap(fn ($w) => [$w->toDateString(), $w->subWeek()->toDateString()])->unique()->values())->get();
        $pick = fn ($m, $w) => $all->first(fn ($v) => $v->metric_id === $m->id && $v->week_start->toDateString() === $w->toDateString());
        $values = $list->mapWithKeys(fn ($m) => [$m->id => $pick($m, $weeks[$m->id])]);
        $last = $list->mapWithKeys(fn ($m) => [$m->id => $pick($m, $weeks[$m->id]->subWeek())]);

        return view('numbers.index', ['list' => $list, 'weeks' => $weeks, 'values' => $values, 'last' => $last, 'waiting' => $waiting, 'cal' => $metrics->cal(), 'currency' => $tenant->organization->currency]);
    }

    public function store(Request $request, Access $access, Metrics $metrics)
    {
        $this->authorize('view', app(Tenant::class)->organization);
        $d = $request->validate(['values' => 'array', 'values.*' => 'nullable|string|max:40', 'weeks' => 'array', 'weeks.*' => 'nullable|date_format:Y-m-d']);
        $seats = $access->formation()->seatIdsHeldBy($access->id());
        $list = Metric::whereIn('owner_seat_id', $seats ?: [0])->whereNull('archived_at')->get()->filter(fn ($m) => $metrics->isDue($m, $metrics->entryWeek($m)))->keyBy('id');
        $errors = [];
        DB::transaction(function () use ($d, $list, $metrics, &$errors) {
            foreach ($d['values'] ?? [] as $id => $raw) {
                if (! isset($list[$id])) {
                    continue;
                }
                // The week shown on the form wins, so a meeting that ends while the form is open cannot move the value.
                $cur = $metrics->cal()->currentWeekStart();
                $shown = $d['weeks'][$id] ?? null;
                $week = in_array($shown, [$cur->toDateString(), $cur->subWeek()->toDateString()], true) ? $shown : $metrics->entryWeek($list[$id])->toDateString();
                $existing = MetricValue::where('metric_id', $id)->where('week_start', $week)->exists();
                if (trim((string) $raw) === '' && ! $existing) {
                    continue;
                }
                try {
                    $metrics->save($list[$id], $week, $raw);
                } catch (ValidationException $e) {
                    $errors['values.'.$id] = $e->validator->errors()->first();
                }
            }
            if ($errors) {
                throw ValidationException::withMessages($errors);
            }
        });

        return back()->with('status', 'Saved');
    }
}
