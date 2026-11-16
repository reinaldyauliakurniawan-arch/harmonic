<?php

namespace App\Http\Controllers\Org;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Metric;
use App\Models\Mission;
use App\Models\MissionMilestone;
use App\Models\Problem;
use App\Models\Procedure;
use App\Models\Task;
use App\Services\Access;
use App\Services\Calendar;
use App\Services\Tenant;
use Illuminate\Http\Request;

/** One search box across the work people look up most: Missions, milestones, problems, tasks, metrics, procedures, events. */
class SearchController extends Controller
{
    private const LIMIT = 10;

    public function index(Request $request, Access $access, Tenant $tenant)
    {
        $this->authorize('view', $tenant->organization);
        $term = trim((string) ($request->validate(['q' => 'nullable|string|max:100'])['q'] ?? ''));
        if (mb_strlen($term) < 2) {
            return view('search.index', ['term' => $term, 'groups' => []]);
        }
        $like = '%'.addcslashes($term, '%_\\').'%';
        $cal = Calendar::for($tenant->organization);
        $take = fn ($q) => $q->limit(self::LIMIT + 1)->get();

        $groups = [
            'Missions' => $take(Mission::with('owner.user')->where('title', 'like', $like)->latest('quarter_start'))
                ->map(fn ($m) => [route('org.missions.show', $m), $m->title, $cal->quarterLabel($m->quarter_start).', '.$m->owner?->name.', '.str_replace('_', ' ', $m->status)]),
            'Milestones' => $take(MissionMilestone::with('mission')->where('title', 'like', $like)->latest('due_date'))
                ->map(fn ($ms) => [route('org.missions.show', $ms->mission_id), $ms->title, 'In '.$ms->mission?->title.($ms->done_at ? ', done' : '')]),
            'Problems' => $take(Problem::where(fn ($q) => $q->where('title', 'like', $like)->orWhere('description', 'like', $like))->latest())
                ->map(fn ($p) => [route('org.problems.show', $p), $p->title, ucfirst($p->status).', opened '.$p->created_at->diffForHumans()]),
            'Tasks' => $take(Task::with('responsible.user')->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('output', 'like', $like))->latest('due_date'))
                ->map(fn ($t) => [route('org.tasks.show', $t), $t->title, $t->responsible?->name.', due '.$t->due_date->format('j M Y').', '.($t->status === 'todo' ? 'to do' : $t->status)]),
            'Metrics' => $take(Metric::whereNull('archived_at')->where('name', 'like', $like)->orderBy('name'))
                ->map(fn ($m) => [route('org.metrics.show', $m), $m->name, 'Metric']),
            'Procedures' => $take(Procedure::whereNull('archived_at')->where('title', 'like', $like)->orderBy('title'))
                ->map(fn ($p) => [route('org.procedures.show', $p), $p->title, $p->published_at ? 'Published' : 'Draft']),
            // Weekly Meeting occurrences repeat every week and would crowd out everything else.
            'Events' => $take(Event::visibleTo($access->me())->where('type', '!=', 'weekly_meeting')->where('title', 'like', $like)->latest('starts_at'))
                ->map(fn ($e) => [route('org.calendar.index', ['event' => $e->id, 'date' => $cal->local($e->starts_at)->toDateString()]), $e->title, Calendar::formatDate($cal->local($e->starts_at))]),
        ];

        return view('search.index', ['term' => $term, 'groups' => array_filter($groups, fn ($g) => $g->isNotEmpty()), 'limit' => self::LIMIT]);
    }
}
