<?php

// Built-in guides for guided events and session agendas (PRD C-05). Each step: title, one or two plain sentences, and optional minutes.
return [
    // Titles and minutes come from Meetings::SEGMENTS and the team's cadence; only the text lives here.
    'weekly_meeting' => [
        'name' => 'Weekly Meeting',
        'steps' => [
            'Each person shares one personal and one work highlight from the week.',
            'Read the team\'s numbers for the week. Anything off or missing drops to the Problem Queue, without discussion.',
            'Each owner says on track or off track for every Mission. Off track drops to the Problem Queue.',
            'Short customer and people news. Anything that needs more than a sentence becomes a problem.',
            'Go through last week\'s tasks: done or not done. Unfinished ones can drop to the Problem Queue.',
            'Pick the top three problems, then solve from the top with I-S.O.L.V.E until time runs out.',
            'Review new and carried-over tasks, agree on the message to cascade, and rate the meeting from 1 to 10.',
        ],
    ],
    'guide_checkin' => [
        'name' => 'Quarterly Check-in',
        'minutes' => 45,
        'steps' => [
            ['What is working', 'Each of you writes down what is going well and what isn\'t, before you compare notes.'],
            ['Missions and Numbers', 'Look at the person\'s Missions and their numbers for the quarter. Talk about the trend, not one bad week.'],
            ['Beliefs at work', 'Talk about where the Belief System shows up in their work. Use real examples instead of scores.'],
            ['Seat fit', 'Check the seat still fits: do they understand it, want it, and have the capacity to do it?'],
            ['One change each', 'Each of you names one thing you will do differently. The leader asks: "What should I do differently for you?"'],
            ['Commitments', 'Turn every commitment into a task with an owner and a due date before you leave.'],
        ],
    ],
    'guide_shoutout' => [
        'name' => 'Belief Shoutout',
        'minutes' => 10,
        'steps' => [
            ['Pick a belief', 'Choose one belief from the Belief System.'],
            ['Name the moment', 'Say who did it and exactly what they did, so everyone can picture it.'],
            ['Say why it matters', 'Explain in one sentence why that action is what the belief looks like here.'],
            ['Post it', 'Write it in the notes so it comes up in the Weekly Meeting headlines.'],
        ],
    ],
    'guide_reflection' => [
        'name' => 'Heart & Head Reflection',
        'minutes' => 90,
        'steps' => [
            ['Set the room', 'Block 60 to 120 minutes alone. Leave your phone in another room.'],
            ['Head', 'Write down the most important problem in your area, and what you have been avoiding.'],
            ['Heart', 'Ask yourself: did I give clear direction, give people what they need, let them own the work, act for the whole team, and hold people to their commitments with respect?'],
            ['One decision', 'End with one decision, written in the notes. Notes stay visible only to you.'],
        ],
    ],
    'guide_passion' => [
        'name' => 'Passion-Performance Matrix',
        'minutes' => 45,
        'steps' => [
            ['List the work', 'Write down everything you did in the last two weeks.'],
            ['Sort it', 'Put each item in one box: love it and great at it; like it and good at it; don\'t like it but good at it; don\'t like it and not good at it.'],
            ['Plan the bottom two', 'For the last two boxes, decide who could take each item over.'],
            ['Hand it off', 'Create a task for every handoff you agreed on.'],
        ],
    ],
    'quarterly_session' => [
        'name' => 'Quarterly session',
        'length' => 'one day, off site if you can',
        'steps' => [
            ['Check in', 'Each person shares their best personal and work news from the last 90 days, what is working and what isn\'t, and what they expect from today.', 15],
            ['Look back', 'Read the 13-week trend of every team metric and last quarter\'s results against the Annual Priority. Talk about what changed, not who is to blame.', 30],
            ['Close last quarter', 'Close every Mission as done or not done. Carry one into the new quarter only if it still matters; otherwise let it go and say why.', 45],
            ['Reread the Fundamentals', 'Read the Fundamentals out loud, section by section. Fix what no longer fits and add any doubts to the long-term Problem Queue.', 60],
            ['Set new Missions', 'List every candidate, then keep, cut, or merge until each team has three to seven. Every Mission gets one owner and a definition of done.', 120],
            ['Long-term problems', 'Add what today surfaced, pick the top three, and work them with I-S.O.L.V.E. Repeat until 30 minutes are left.', 150],
            ['Next steps', 'Agree who does what next and the message every leader takes back to their team.', 15],
            ['Wrap up', 'Each person says whether the day met what they expected and rates it from 1 to 10.', 15],
        ],
    ],
    'annual_session' => [
        'name' => 'Annual session',
        'length' => 'two days, off site if you can',
        'steps' => [
            ['Day 1: check in', 'Each person shares the three best moments of their year, personal and work, and what they expect from these two days.', 30],
            ['Day 1: look back at the year', 'Compare the year with the Annual Priority, number by number and goal by goal, and close last quarter\'s Missions.', 60],
            ['Day 1: team health', 'For every teammate, each person names the one thing they do best and the one thing that would make them better. Then read the latest Company Diagnostic and Leadership Assessment 360 results.', 120],
            ['Day 1: strengths and threats', 'List strengths, weaknesses, opportunities, and threats. Every weakness or threat worth working on goes to the long-term Problem Queue.', 60],
            ['Day 1: refresh the Fundamentals', 'Rework the Fundamentals from the Belief System to The Main Stage, then redraw the 3-Year Snapshot.', 180],
            ['Day 2: set the Annual Priority', 'Agree on the revenue, profit, and measurables that define a good year, and three to seven goals that move you toward the 3-Year Snapshot.', 150],
            ['Day 2: first-quarter Missions', 'Set the Missions for the first quarter of the new year, three to seven per team, each with one owner.', 120],
            ['Day 2: long-term problems', 'Pick the top three and work them with I-S.O.L.V.E until 30 minutes are left.', 150],
            ['Day 2: next steps and wrap up', 'Agree who does what and what to cascade, then each person rates the two days from 1 to 10.', 30],
        ],
    ],
];
