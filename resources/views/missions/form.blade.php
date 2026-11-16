<x-app width="reading" title="New Mission">
    <x-page-header title="New Mission" description="A 90-day priority. Company Missions are set by leadership, team Missions by the team leader, personal ones by the owner or anyone above them." />
    <x-errors />
    <form method="POST" action="{{ route('org.missions.store') }}" class="box grid gap-4 sm:grid-cols-2" novalidate>
        @csrf
        <x-field name="level" label="Level" type="select" :options="['personal' => 'Personal', 'team' => 'Team', 'company' => 'Company']" :value="$preset['level'] ?? 'personal'" />
        <x-field name="team_seat_id" label="Team (team Missions)" type="select" :options="['' => 'No team'] + $teams" :value="$preset['team_seat_id'] ?? ''" />
        <x-field name="title" label="Title" required maxlength="160" class="sm:col-span-2" />
        <x-field name="done_definition" label="Definition of done" type="textarea" rows="3" placeholder="How will everyone know it's done?" maxlength="500" class="sm:col-span-2" />
        <x-field name="owner_id" label="Owner" type="select" :options="$members" :value="$preset['owner_id'] ?? app(\App\Services\Tenant::class)->membership->id" />
        <x-field name="quarter_start" label="Quarter" type="select" :options="$quarters" :value="$preset['quarter_start'] ?? null" />
        @if ($goals)
            <x-field name="annual_goal" label="Annual Priority goal (optional)" type="select" :options="['' => 'None'] + array_combine($goals, $goals)" :value="$preset['annual_goal'] ?? ''" class="sm:col-span-2" />
        @endif
        <x-field name="parent_id" label="Supports (optional)" type="select" :options="['' => 'None'] + $parents->mapWithKeys(fn ($p) => [$p->id => ucfirst($p->level).': '.$p->title])->all()" class="sm:col-span-2" />
        <div class="sm:col-span-2"><button class="btn btn-primary">Create Mission</button></div>
    </form>
</x-app>
