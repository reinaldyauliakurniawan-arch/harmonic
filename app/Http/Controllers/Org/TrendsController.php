<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Controller;
use App\Models\Meeting;
use App\Models\Metric;
use App\Models\MetricValue;
use App\Models\Mission;
use App\Models\Problem;
use App\Services\Access;
use App\Services\Calendar;
use App\Services\Tasks;
use App\Services\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Trends: how one team's rhythm moves over the last 13 finished weeks and the last quarters. Read-only, built from existing rows. */
class TrendsController extends Controller
{
    public function index(Request $request, Access $access, Tenant $tenant, Tasks $tasks)
    {
        $this->authorize('view', $tenant->organization);
        $f = $access->formation();
        $teams = $f->teamOptions();
        if (! $teams) {
            return view('trends.index', ['teams' => []]);
        }
        $team = (int) $this->pickTeam($request->query('team'), $teams, $f->teamIdsOf($access->id())[0] ?? array_key_first($teams));
        $cal = Calendar::for($tenant->organization);
        $memberIds = $f->teamMemberIds($team);
        // Finished weeks only, so a half-entered current week never drags the line down.
        $weeks = array_map(fn ($w) => $w->subWeek(), $cal->trailingWeeks(13));
        $keys = array_map(fn ($w) => $w->toDateString(), $weeks);
        $from = $weeks[0]->utc();
        $to = $weeks[12]->addDays(7)->utc();
        $weekOf = fn ($utc) => $cal->weekStart($cal->local($utc))->toDateString();

        $metricIds = Metric::where('team_seat_id', $team)->whereNull('archived_at')->pluck('id');
        $cells = MetricValue::whereIn('metric_id', $metricIds)->whereIn('week_start', $keys)->whereNotNull('status')->get(['week_start', 'status'])
            ->groupBy(fn ($v) => $v->week_start->toDateString());
        $metricPct = array_map(fn ($k) => isset($cells[$k]) ? (int) round(100 * $cells[$k]->where('status', 'on')->count() / $cells[$k]->count()) : null, $keys);

        $taskPct = array_map(fn ($w) => $tasks->completionRate($team, $w), $weeks);

        $meetings = Meeting::where('team_seat_id', $team)->whereNotNull('ended_at')->whereBetween('scheduled_for', [$from, $to])->get();
        $avg = DB::table('meeting_ratings')->whereIn('meeting_id', $meetings->pluck('id'))->groupBy('meeting_id')->selectRaw('meeting_id, avg(score) a')->pluck('a', 'meeting_id');
        $byWeek = $meetings->filter(fn ($m) => isset($avg[$m->id]))->groupBy(fn ($m) => $weekOf($m->scheduled_for))
            ->map(fn ($ms) => round($ms->avg(fn ($m) => (float) $avg[$m->id]), 1));
        $rating = array_map(fn ($k) => $byWeek[$k] ?? null, $keys);

        $problems = Problem::where('team_seat_id', $team)
            ->where(fn ($q) => $q->whereBetween('created_at', [$from, $to])->orWhereBetween('solved_at', [$from, $to]))->get(['created_at', 'solved_at']);
        $raised = $problems->filter(fn ($p) => $p->created_at->between($from, $to))->countBy(fn ($p) => $weekOf($p->created_at));
        $solved = $problems->filter(fn ($p) => $p->solved_at?->between($from, $to))->countBy(fn ($p) => $weekOf($p->solved_at));

        $current = $cal->quarterIndex($cal->today());
        $quarters = collect(range($current - 4, $current))->map(function ($i) use ($cal, $team, $memberIds) {
            $start = $cal->quarterStart($i);
            $counts = Mission::where('quarter_start', $start->toDateString())
                ->where(fn ($q) => $q->where('team_seat_id', $team)->orWhere(fn ($q) => $q->where('level', 'personal')->whereIn('owner_id', $memberIds)))
                ->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
            $done = (int) ($counts['done'] ?? 0);
            $notDone = (int) ($counts['not_done'] ?? 0);

            return ['label' => $cal->quarterLabel($start), 'total' => (int) $counts->sum(), 'done' => $done, 'not_done' => $notDone,
                'open' => (int) (($counts['on_track'] ?? 0) + ($counts['off_track'] ?? 0)), 'rate' => $done + $notDone ? (int) round(100 * $done / ($done + $notDone)) : null];
        })->reverse()->values();

        $mean = function (array $v) {
            $v = array_filter($v, fn ($x) => $x !== null);

            return $v ? array_sum($v) / count($v) : null;
        };
        $totalRaised = $raised->sum();
        $totalSolved = $solved->sum();

        return view('trends.index', [
            'teams' => $teams, 'team' => $team, 'labels' => array_map(fn ($w) => $w->format('j M'), $weeks),
            'metricPct' => $metricPct, 'taskPct' => $taskPct, 'rating' => $rating,
            'raised' => array_map(fn ($k) => $raised[$k] ?? 0, $keys), 'solved' => array_map(fn ($k) => $solved[$k] ?? 0, $keys),
            'quarters' => $quarters,
            'figures' => [
                [$mean($metricPct), '%', 'of metric weeks on track'],
                [$mean($taskPct), '%', 'of tasks done on time'],
                [$mean($rating), '', 'average meeting rating'],
                [$totalRaised ? round(100 * $totalSolved / $totalRaised) : null, '%', $totalSolved.' solved of '.$totalRaised.' raised'],
            ],
        ]);
    }
}
