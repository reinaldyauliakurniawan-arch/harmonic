<?php

use App\Models\Metric;
use App\Models\MetricValue;
use App\Services\Calendar;

test('search finds work across modules, escapes wildcards, and never shows another organization or someone else\'s private event', function () {
    $t = orgTree();
    $mission = mkMission($t['rep'], $t['sales']->id);
    $mission->forceFill(['title' => 'Launch pricing page'])->save();
    $task = mkTask(['r' => $t['rep']->id, 'title' => 'Draft pricing copy']);
    $problem = mkProblem($t['lead'], $t['sales']->id);
    $problem->forceFill(['description' => 'Customers ask about pricing tiers'])->save();
    mkEvent($t['lead'], 'private', ['title' => 'Pricing worry, private']);
    mkEvent($t['rep'], 'org', ['title' => 'Pricing workshop']);
    $org = $t['org'];

    makeOrg('Beta');
    $other = mkMission(makeMember('Bea Beta'));
    $other->forceFill(['title' => 'Beta pricing secret'])->save();

    actAs($t['rep'])->get(ou('search', ['q' => 'pricing']))->assertOk()
        ->assertSee('Launch pricing page')->assertSee('Draft pricing copy')->assertSee('Problem x')->assertSee('Pricing workshop')
        ->assertDontSee('Beta pricing secret')->assertDontSee('Pricing worry, private');
    actAs($t['lead'])->get(ou('search', ['q' => 'pricing']))->assertSee('Pricing worry, private');
    actAs($t['rep'])->get(ou('search', ['q' => '%']))->assertOk()->assertSee('Type at least two characters');
    actAs($t['rep'])->get(ou('search', ['q' => '%%']))->assertOk()->assertSee('Nothing matches %%');
    actAs($t['rep'])->get(ou('search'))->assertOk()->assertSee('Type at least two characters');
    expect($org->id)->not->toBe($other->organization_id);
});

test('trends show a team\'s finished weeks and quarters, with empty states', function () {
    $t = orgTree();
    $cal = Calendar::for($t['org']);
    $last = $cal->currentWeekStart()->subWeek();
    $metric = new Metric(['name' => 'Calls', 'team_seat_id' => $t['sales']->id, 'owner_seat_id' => $t['repSeat']->id, 'unit' => 'number', 'operator' => 'gte', 'goal_value' => 10]);
    $metric->save();
    foreach ([[$last, 'on'], [$last->subWeek(), 'off']] as [$week, $status]) {
        (new MetricValue)->forceFill(['metric_id' => $metric->id, 'week_start' => $week->toDateString(), 'value' => 5, 'operator' => 'gte', 'goal_value' => 10, 'status' => $status, 'entered_by' => $t['rep']->id])->save();
    }
    $p = mkProblem($t['lead'], $t['sales']->id);
    $p->forceFill(['created_at' => $last->addDay()->utc(), 'status' => 'solved', 'solved_at' => $last->addDays(2)->utc()])->save();
    $prevQuarter = $cal->quarterStart($cal->quarterIndex($cal->today()) - 1);
    foreach (['done', 'not_done'] as $status) {
        mkMission($t['lead'], $t['sales']->id, $status)->forceFill(['quarter_start' => $prevQuarter->toDateString()])->save();
    }

    actAs($t['rep'])->get(ou('trends.index', ['team' => $t['sales']->id]))->assertOk()
        ->assertSee('50%')->assertSee('1 solved of 1 raised')->assertSee('Metrics on track')
        ->assertSee('No tasks were due in these weeks.')->assertSee('No rated meetings in these weeks.')
        ->assertSee($cal->quarterLabel($prevQuarter));

    makeOrg('Empty');
    actAs(makeMember('Solo'))->get(ou('trends.index'))->assertOk()->assertSee('No teams yet');
});
