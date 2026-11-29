<?php

use App\Models\RubricLevel;
use App\Services\Onboarding;

beforeEach(fn () => $this->travelTo('2026-11-14 03:00:00'));

test('missions timeline places milestones, tasks and today inside the quarter', function () {
    $t = orgTree();
    $this->travelTo('2026-10-12 03:00:00');
    $m = mkMission($t['rep'], $t['sales']->id);
    $ms = $m->milestones()->create(['title' => 'Pricing draft', 'due_date' => '2026-10-19', 'sort_order' => 1]);
    $task = mkTask(['title' => 'Write copy', 'r' => $t['rep']->id, 'due_date' => '2026-10-25']);
    $task->forceFill(['source_type' => 'milestone', 'source_id' => $ms->id])->save();
    $this->travelTo('2026-11-14 03:00:00');

    actAs($t['lead'])->get(ou('missions.index', ['view' => 'timeline']))->assertOk()
        ->assertSee('Pricing draft')->assertSee('Write copy')->assertSee('Milestone, Mon, 19 Oct, late')
        ->assertSee('x="15.93%"', false)
        ->assertSee('x="7.69%" y="18" width="15.39%"', false)
        ->assertSee('x1="44.51%"', false)
        ->assertSee('Task, Rio Rep, due Sun, 25 Oct, overdue');
});

test('missions list shows the quarter tally and the timeline has an empty state', function () {
    $t = orgTree();
    mkMission($t['rep'], $t['sales']->id);
    mkMission($t['rep'], null, 'off_track');
    actAs($t['rep'])->get(ou('missions.index'))->assertSee('2 Missions: 1 on track, 1 off track');
    actAs($t['rep'])->get(ou('missions.index', ['view' => 'timeline', 'qi' => 3]))->assertSee('No Missions this quarter');
});

test('task rows mark done in one click, and ask first when steps are open', function () {
    $t = orgTree();
    $task = mkTask(['title' => 'Call supplier', 'r' => $t['rep']->id]);
    actAs($t['rep'])->get(ou('tasks.index'))->assertSee('Mark done: Call supplier');
    actAs($t['ops'])->get(ou('tasks.index', ['tab' => 'all']))->assertDontSee('Mark done: Call supplier')->assertSee('Call supplier');

    $task->steps()->create(['title' => 'Find number', 'sort_order' => 1]);
    actAs($t['rep'])->from(ou('tasks.index'))->post(ou('tasks.status', [$task]), ['status' => 'done'])->assertSessionHas('confirm_done');
    expect($task->fresh()->status)->toBe('todo');
    actAs($t['rep'])->withSession(['confirm_done' => [$task->id, 1]])->get(ou('tasks.index'))->assertSee("1 step isn't checked. Mark as done anyway?");
    actAs($t['rep'])->post(ou('tasks.status', [$task]), ['status' => 'done', 'confirmed' => 1]);
    expect($task->fresh()->status)->toBe('done');
    actAs($t['ops'])->post(ou('tasks.status', [$task]), ['status' => 'todo'])->assertForbidden();
});

test('the last team picked is remembered across team pages', function () {
    $t = orgTree();
    $key = 'team_'.$t['org']->id;
    actAs($t['admin'])->get(ou('problems.index', ['team' => $t['sales']->id]))->assertCookie($key, (string) $t['sales']->id);
    actAs($t['admin'])->withCookie($key, (string) $t['sales']->id)->get(ou('metrics.index'))->assertViewHas('team', $t['sales']->id);
    actAs($t['admin'])->withCookie($key, '999999')->get(ou('metrics.index'))->assertViewHas('team', $t['root']->id);
});

test('home says how soon the next meeting is', function () {
    $t = orgTree();
    mkEvent($t['admin'], 'team', ['type' => 'weekly_meeting', 'team_seat_id' => $t['root']->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour()]);
    actAs($t['admin'])->get(ou('home'))->assertSee('Tomorrow');
});

test('new organizations get a description for every rubric level', function () {
    makeOrg();
    expect(RubricLevel::orderBy('score')->pluck('description')->all())->toBe(array_values(Onboarding::RUBRIC_TEXT));
});

test('empty states tell an empty space apart from filters that hide everything', function () {
    $t = orgTree();
    mkMission($t['rep'], $t['sales']->id);
    actAs($t['rep'])->get(ou('missions.index', ['level' => 'company']))->assertSee('No Missions match these filters')->assertSee('Clear filters');
    actAs($t['rep'])->get(ou('tasks.index'))->assertSee('Nothing on your plate');
    actAs($t['rep'])->get(ou('tasks.index', ['due' => 'overdue']))->assertSee('No tasks match these filters');
    actAs($t['rep'])->get(ou('problems.index', ['team' => $t['sales']->id, 'tab' => 'long']))->assertSee('No long-term problems')->assertSee('horizon=long', false);
    actAs($t['rep'])->get(ou('problems.index', ['team' => $t['sales']->id, 'tab' => 'solved']))->assertSee('Nothing solved yet')->assertDontSee('Raise anything');
    actAs($t['rep'])->get(ou('boards.index', ['archived' => 1]))->assertSee('No archived boards');
});

test('the appearance switch works for guests and members and only takes known themes', function () {
    $this->get('/login')->assertSee('Switch to dark appearance')->assertSee('Switch to light appearance');
    $this->from('/login')->put(route('profile.theme'), ['theme' => 'dark'])->assertRedirect('/login')->assertCookie('theme', 'dark');
    $this->from('/login')->put(route('profile.theme'), ['theme' => 'neon'])->assertSessionHasErrors('theme')->assertCookieMissing('theme');

    $t = orgTree();
    actAs($t['rep'])->get(ou('home'))->assertSee('Switch to light appearance');
    actAs($t['rep'])->from(ou('home'))->put(route('profile.theme'), ['theme' => 'light'])->assertRedirect(ou('home'))->assertCookie('theme', 'light');
});

test('the solve statement hint follows the PRD and the organization picker uses the rewritten copy', function () {
    $t = orgTree();
    $p = mkProblem($t['lead'], $t['sales']->id);
    actAs($t['rep'])->post(ou('solve.start', [$p]), ['mode' => 'quick']);
    actAs($t['rep'])->get(ou('problems.show', [$p]))->assertSee('Say the problem in one sentence. Not the symptom, not the fix.');

    $user = $t['admin']->user;
    app(Onboarding::class)->createOrganization('Second Org', 'active', 'invite', $user);
    session()->forget('password_hash_web');
    $this->actingAs($user)->get(route('start'))->assertOk()
        ->assertSee('You can switch later from the organization name at the top of the navigation.');
});

test('a published version with only some parts filled still renders every Fundamentals page', function () {
    $t = orgTree();
    $f = new \App\Models\Fundamental(['content' => ['annual' => ['goals' => ['Grow revenue 20%']]]]);
    $f->forceFill(['version' => 1, 'status' => 'published'])->save();
    foreach (['', 'plan'] as $page) {
        actAs($t['rep'])->get(ou('fundamentals.show', $page ? ['page' => $page] : []))->assertOk();
    }
    actAs($t['rep'])->get(ou('fundamentals.show', ['page' => 'plan']))->assertSee('Grow revenue 20%');
});

test('quick solve keeps a half-typed draft when a field loses focus, and Mark solved still enforces the rules', function () {
    $t = orgTree();
    $p = mkProblem($t['lead'], $t['sales']->id);
    actAs($t['rep'])->post(ou('solve.start', [$p]), ['mode' => 'quick']);

    actAs($t['rep'])->postJson(ou('solve.quick', [$p]), ['statement' => 'Too short', 'solution' => 'Call them back'])->assertOk()->assertJson(['saved' => true]);
    expect($p->fresh()->solve->statement)->toBe('Too short')->and($p->fresh()->status)->toBe('solving');
    actAs($t['rep'])->get(ou('problems.show', [$p]))->assertSee('Too short')->assertSee('Call them back');

    actAs($t['rep'])->post(ou('solve.quick', [$p]), ['statement' => 'Too short', 'solved' => 1])->assertSessionHasErrors('statement');
    expect($p->fresh()->status)->toBe('solving');
});
