<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\Mission;
use App\Models\MissionMilestone;
use App\Models\Task;
use App\Services\Access;
use App\Services\Calendar;
use App\Services\Fundamentals;
use App\Services\Tasks;
use App\Services\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Quarterly Breakthrough Missions (PRD MI-01 to MI-04). */
class MissionController extends Controller
{
    public function index(Request $request, Access $access, Tenant $tenant)
    {
        $this->authorize('view', $tenant->organization);
        $cal = Calendar::for($tenant->organization);
        $q = $request->validate(['qi' => 'nullable|integer|between:-200,200', 'level' => 'nullable|in:company,team,personal', 'team' => 'nullable|integer', 'owner' => 'nullable|integer', 'view' => 'nullable|in:list,cascade,timeline']);
        $current = $cal->quarterIndex($cal->today());
        $qi = $q['qi'] ?? $current;
        $qs = $cal->quarterStart($qi)->toDateString();
        $missions = Mission::with(['owner.user', 'milestones'])->where('quarter_start', $qs)
            ->when($q['level'] ?? null, fn ($w, $l) => $w->where('level', $l))
            ->when($q['team'] ?? null, fn ($w, $t) => $w->where('team_seat_id', $t))
            ->when($q['owner'] ?? null, fn ($w, $o) => $w->where('owner_id', $o))
            ->orderByRaw("field(level, 'company', 'team', 'personal')")->orderBy('id')->get();

        $view = $q['view'] ?? 'list';

        return view('missions.index', [
            'missions' => $missions, 'q' => $q, 'qi' => $qi, 'current' => $current, 'cal' => $cal, 'view' => $view,
            'timeline' => $view === 'timeline' ? $this->timeline($missions, $cal, $qs) : null,
            'teams' => $access->formation()->teamOptions(), 'members' => Tasks::memberOptions(),
        ]);
    }

    /**
     * Gantt rows for one quarter: each Mission spans the quarter, milestones sit on their due dates,
     * and linked tasks run from the day they were created to their due date. Positions are percent of the quarter.
     */
    private function timeline($missions, Calendar $cal, string $qs): array
    {
        $start = Carbon::parse($qs);
        $pct = fn (string $date) => round(max(0, min(100, $start->diffInDays(Carbon::parse($date), false) / 91 * 100)), 2);
        $today = $cal->today()->toDateString();
        $milestoneIds = $missions->flatMap->milestones->pluck('mission_id', 'id');
        $tasks = Task::with('responsible.user')
            ->where(fn ($w) => $w->where('source_type', 'mission')->whereIn('source_id', $missions->pluck('id')->all() ?: [0])
                ->orWhere(fn ($w) => $w->where('source_type', 'milestone')->whereIn('source_id', $milestoneIds->keys()->all() ?: [0])))
            ->where('status', '!=', 'cancelled')->orderBy('due_date')->get()
            ->groupBy(fn ($t) => $t->source_type === 'mission' ? $t->source_id : $milestoneIds[$t->source_id]);

        $byParent = $missions->groupBy(fn ($m) => $missions->contains('id', $m->parent_id) ? $m->parent_id : 0);
        $rows = [];
        $walk = function ($parent, $depth) use (&$walk, &$rows, $byParent, $pct, $today, $tasks, $cal) {
            foreach ($byParent[$parent] ?? [] as $m) {
                $count = $m->milestones->count();
                $rows[] = [
                    'm' => $m, 'depth' => $depth,
                    'progress' => $count ? round($m->milestones->whereNotNull('done_at')->count() / $count * 100) : null,
                    'milestones' => $m->milestones->map(fn ($ms) => ['ms' => $ms, 'at' => $ms->due_date ? $pct($ms->due_date->copy()->addHours(12)->toDateTimeString()) : null,
                        'late' => ! $ms->done_at && $ms->due_date && $ms->due_date->toDateString() < $today])->all(),
                    'tasks' => ($tasks[$m->id] ?? collect())->map(function ($t) use ($pct, $today, $cal) {
                        $from = $pct(min($cal->local($t->created_at)->toDateString(), $t->due_date->toDateString()));
                        $to = $pct($t->due_date->copy()->addDay()->toDateString());

                        return ['t' => $t, 'from' => $from, 'width' => max(round($to - $from, 2), 1.1), 'late' => $t->isOpen() && $t->due_date->toDateString() < $today];
                    })->all(),
                ];
                $walk($m->id, $depth + 1);
            }
        };
        $walk(0, 0);
        $now = $start->diffInDays(Carbon::parse($today), false);

        return ['rows' => $rows, 'today' => $now >= 0 && $now < 91 ? round(($now + 0.5) / 91 * 100, 2) : null];
    }

    public function create(Request $request, Access $access, Tenant $tenant)
    {
        $this->authorize('view', $tenant->organization);
        $cal = Calendar::for($tenant->organization);

        return view('missions.form', ['mission' => null, 'cal' => $cal, 'teams' => $access->formation()->teamOptions(), 'members' => Tasks::memberOptions(),
            'parents' => Mission::whereIn('level', ['company', 'team'])->whereIn('status', ['on_track', 'off_track'])->where('quarter_start', '>=', $cal->currentQuarterStart()->toDateString())->get(),
            'quarters' => $this->quarterOptions($cal), 'goals' => $this->goals(),
            'preset' => $request->only(['level', 'team_seat_id', 'owner_id', 'quarter_start', 'annual_goal'])]);
    }

    /** The current quarter and three ahead, so the planning board can hold the rest of the year. */
    private function quarterOptions(Calendar $cal): array
    {
        $now = $cal->quarterIndex($cal->today());
        $out = [];
        foreach (range(0, 3) as $i) {
            $out[$cal->quarterStart($now + $i)->toDateString()] = $cal->quarterLabel($cal->quarterStart($now + $i)).[' (current)', ' (next)', '', ''][$i];
        }

        return $out;
    }

    /** Goals of the latest published Annual Priority. */
    private function goals(): array
    {
        return app(Fundamentals::class)->latest()?->content['annual']['goals'] ?? [];
    }

    /** Planning board: the current quarter and three ahead, side by side, with Annual Priority goals and the Missions serving them. */
    public function plan(Request $request, Access $access, Tenant $tenant)
    {
        $this->authorize('view', $tenant->organization);
        $cal = Calendar::for($tenant->organization);
        $q = $request->validate(['level' => 'nullable|in:company,team,personal', 'team' => 'nullable|integer']);
        $quarters = $this->quarterOptions($cal);
        $missions = Mission::with('owner.user')->whereIn('quarter_start', array_keys($quarters))->whereIn('status', ['on_track', 'off_track', 'done', 'not_done'])
            ->when($q['level'] ?? null, fn ($w, $l) => $w->where('level', $l))
            ->when($q['team'] ?? null, fn ($w, $t) => $w->where('team_seat_id', $t))
            ->orderByRaw("field(level, 'company', 'team', 'personal')")->orderBy('id')->get();
        $goals = $this->goals();

        return view('missions.plan', [
            'cal' => $cal, 'q' => $q, 'quarters' => $quarters, 'goals' => $goals, 'teams' => $access->formation()->teamOptions(),
            'columns' => collect($quarters)->map(fn ($label, $start) => $missions->filter(fn ($m) => $m->quarter_start->toDateString() === $start)->values()),
            'byGoal' => $missions->whereNotNull('annual_goal')->groupBy('annual_goal'),
            'unlinked' => $missions->whereNull('annual_goal')->count(),
        ]);
    }

    /** Moves an open Mission to another quarter on the board; dated milestones must still fit the new quarter. */
    public function moveQuarter(Request $request, Mission $mission, Tenant $tenant)
    {
        $this->authorize('update', $mission);
        abort_unless($mission->isOpen(), 422);
        $cal = Calendar::for($tenant->organization);
        $to = $request->validate(['quarter_start' => 'required|in:'.implode(',', array_keys($this->quarterOptions($cal)))])['quarter_start'];
        $end = $cal->quarterEndFor(Carbon::parse($to))->toDateString();
        $outside = $mission->milestones()->whereNotNull('due_date')->where(fn ($w) => $w->where('due_date', '<', $to)->orWhere('due_date', '>', $end))->count();
        if ($outside) {
            throw ValidationException::withMessages(['quarter_start' => $outside.' '.($outside === 1 ? 'milestone is' : 'milestones are').' due outside that quarter. Change their dates first.']);
        }
        $mission->quarter_start = $to;
        $mission->save();

        return back()->with('status', 'Moved to '.$cal->quarterLabel(Carbon::parse($to)));
    }

    public function store(Request $request, Access $access, Tenant $tenant)
    {
        $cal = Calendar::for($tenant->organization);
        $d = $request->validate([
            'level' => 'required|in:company,team,personal', 'team_seat_id' => 'nullable|required_if:level,team|integer',
            'owner_id' => 'required|integer', 'title' => 'required|string|min:5|max:160', 'done_definition' => 'required|string|min:10|max:500',
            'quarter_start' => 'required|in:'.implode(',', array_keys($this->quarterOptions($cal))), 'parent_id' => 'nullable|integer',
            'annual_goal' => ['nullable', 'string', Rule::in($this->goals())],
        ], ['annual_goal.in' => 'Pick a goal from the current Annual Priority.']);
        $team = $d['level'] === 'team' ? (int) $d['team_seat_id'] : null;
        $this->authorize('create', [Mission::class, $d['level'], $team, (int) $d['owner_id']]);
        $f = $access->formation();
        abort_unless(Membership::active()->whereKey($d['owner_id'])->exists(), 422);
        if ($team && ! in_array((int) $d['owner_id'], $f->teamMemberIds($team), true)) {
            throw ValidationException::withMessages(['owner_id' => 'The owner must be a member of that team.']);
        }
        $parent = null;
        if ($d['parent_id'] ?? null) {
            $parent = Mission::findOrFail($d['parent_id']);
            $ok = ($d['level'] === 'team' && $parent->level === 'company') || ($d['level'] === 'personal' && in_array($parent->level, ['company', 'team'], true));
            if (! $ok) {
                throw ValidationException::withMessages(['parent_id' => 'Team Missions link to company Missions; personal Missions link to team or company Missions.']);
            }
        }
        $m = new Mission(['level' => $d['level'], 'team_seat_id' => $team, 'parent_id' => $parent?->id, 'title' => $d['title'], 'done_definition' => $d['done_definition'], 'quarter_start' => $d['quarter_start']]);
        $m->annual_goal = $d['annual_goal'] ?? null;
        $m->owner_id = (int) $d['owner_id'];
        $m->created_by = $access->id();
        $m->status = 'on_track';
        $m->status_updated_at = now();
        $m->save();

        return redirect()->route('org.missions.show', $m)->with('status', 'Mission created');
    }

    public function show(Mission $mission, Access $access, Tenant $tenant)
    {
        $this->authorize('view', $mission);
        $mission->load(['owner.user', 'milestones', 'parent', 'children.owner.user']);
        $cal = Calendar::for($tenant->organization);
        $tasks = Task::where(fn ($q) => $q->where('source_type', 'mission')->where('source_id', $mission->id)
            ->orWhere(fn ($q) => $q->where('source_type', 'milestone')->whereIn('source_id', $mission->milestones->pluck('id'))))->with('responsible.user')->get();
        $end = $cal->quarterEndFor($mission->quarter_start);

        return view('missions.show', [
            'mission' => $mission, 'cal' => $cal, 'tasks' => $tasks, 'end' => $end, 'ended' => $end->lt($cal->today()),
            'teams' => $access->formation()->teamOptions(), 'members' => Tasks::memberOptions(),
            'carried' => $mission->carried_from_id ? Mission::withTrashed()->find($mission->carried_from_id) : null,
            'goals' => $this->goals(), 'quarters' => $this->quarterOptions($cal),
        ]);
    }

    public function update(Request $request, Mission $mission)
    {
        $this->authorize('update', $mission);
        // A goal dropped from a newer Annual Priority may stay on the Missions already linked to it.
        $d = $request->validate(['title' => 'required|string|min:5|max:160', 'done_definition' => 'required|string|min:10|max:500',
            'annual_goal' => ['nullable', 'string', Rule::in(array_filter([...$this->goals(), $mission->annual_goal]))]], ['annual_goal.in' => 'Pick a goal from the current Annual Priority.']);
        $mission->fill(['title' => $d['title'], 'done_definition' => $d['done_definition']]);
        $mission->annual_goal = $d['annual_goal'] ?? null;
        $mission->save();

        return back()->with('status', 'Saved');
    }

    public function status(Request $request, Mission $mission)
    {
        $this->authorize('status', $mission);
        abort_unless($mission->isOpen(), 422);
        $mission->status = $request->validate(['status' => 'required|in:on_track,off_track'])['status'];
        $mission->status_updated_at = now();
        $mission->save();

        return back()->with('status', $mission->status === 'on_track' ? 'Marked on track' : 'Marked off track');
    }

    /** MI-03: Done, Not done, or carry into next quarter. Never automatic. */
    public function close(Request $request, Mission $mission, Tenant $tenant)
    {
        $this->authorize('close', $mission);
        abort_unless($mission->isOpen(), 422);
        $result = $request->validate(['result' => 'required|in:done,not_done,carry'])['result'];
        $cal = Calendar::for($tenant->organization);
        $copy = DB::transaction(function () use ($mission, $result, $cal) {
            $mission->status = $result === 'done' ? 'done' : 'not_done';
            $mission->closed_at = now();
            $mission->save();
            if ($result !== 'carry') {
                return null;
            }
            $copy = $mission->replicate(['status', 'closed_at', 'carried_from_id', 'status_updated_at']);
            $copy->quarter_start = $cal->quarterStart($cal->quarterIndex($mission->quarter_start) + 1)->toDateString();
            $copy->status = 'on_track';
            $copy->status_updated_at = now();
            $copy->carried_from_id = $mission->id;
            $copy->save();
            foreach ($mission->milestones()->whereNull('done_at')->get() as $ms) {
                $copy->milestones()->create(['title' => $ms->title, 'sort_order' => $ms->sort_order]);
            }

            return $copy;
        });

        return $copy ? redirect()->route('org.missions.show', $copy)->with('status', 'Carried into next quarter') : back()->with('status', 'Closed');
    }

    public function destroy(Mission $mission)
    {
        $this->authorize('delete', $mission);
        $mission->delete();

        return redirect()->route('org.missions.index')->with('status', 'Mission deleted');
    }

    public function addMilestone(Request $request, Mission $mission, Tenant $tenant)
    {
        $this->authorize('update', $mission);
        $cal = Calendar::for($tenant->organization);
        $end = $cal->quarterEndFor($mission->quarter_start)->toDateString();
        $d = $request->validate(['title' => 'required|string|min:2|max:160', 'due_date' => 'nullable|date|after_or_equal:'.$mission->quarter_start->toDateString().'|before_or_equal:'.$end],
            ['due_date.after_or_equal' => 'Pick a date inside the Mission\'s quarter.', 'due_date.before_or_equal' => 'Pick a date inside the Mission\'s quarter.']);
        if ($mission->milestones()->count() >= 10) {
            throw ValidationException::withMessages(['title' => 'A Mission has at most 10 milestones.']);
        }
        $mission->milestones()->create($d + ['sort_order' => (int) $mission->milestones()->max('sort_order') + 1]);

        return back()->with('status', 'Milestone added');
    }

    public function toggleMilestone(Mission $mission, MissionMilestone $milestone)
    {
        $this->authorize('update', $mission);
        abort_unless($milestone->mission_id === $mission->id, 404);
        $milestone->done_at = $milestone->done_at ? null : now();
        $milestone->save();

        return back();
    }

    public function destroyMilestone(Mission $mission, MissionMilestone $milestone)
    {
        $this->authorize('update', $mission);
        abort_unless($milestone->mission_id === $mission->id, 404);
        $milestone->delete();

        return back()->with('status', 'Milestone removed');
    }
}
