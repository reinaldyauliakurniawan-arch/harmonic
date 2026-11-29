@props(['title' => null])
@php
    // The six sections and their taglines, exactly as PRD section 3 names them.
    $sections = [
        ['Direction', 'The score everyone plays from'],
        ['Measurements', 'The tempo keeping you in rhythm'],
        ['Team', 'The musicians in their right seats'],
        ['Resolution', 'Detecting and resolving dissonance'],
        ['Procedures', 'How all the parts arrange together'],
        ['Discipline', 'The actual performance'],
    ];
    // One line per section, each the next harmonic of the first: the product's name drawn as its backdrop.
    $waves = [];
    foreach (range(1, 6) as $n) {
        $d = '';
        for ($x = 0; $x <= 1440; $x += 12) {
            $d .= ($x ? 'L' : 'M').$x.' '.round(80 + $n * 64 + 40 / sqrt($n) * sin($x / 1440 * $n * 2 * M_PI + $n), 1);
        }
        $waves[] = $d;
    }
@endphp
<!doctype html>
<html lang="en" @if (in_array(request()->cookie('theme'), ['light', 'dark'], true)) data-theme="{{ request()->cookie('theme') }}" @endif>
<head><x-head :title="$title" /></head>
<body class="relative min-h-screen overflow-x-hidden lg:grid lg:grid-cols-[minmax(0,6fr)_minmax(0,5fr)]">
    <svg class="staff pointer-events-none fixed inset-0 -z-0 h-full w-full text-ink" viewBox="0 0 1440 600" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
        @foreach ($waves as $d)
            <path d="{{ $d }}" />
        @endforeach
    </svg>

    <header class="relative flex flex-col px-6 pb-2 pt-8 lg:h-screen lg:px-16 lg:py-14">
        <div class="flex items-center justify-between"><a href="{{ url('/') }}" class="text-ink" aria-label="Harmonic home"><x-logo class="h-6" /></a><x-theme-toggle /></div>
        <div class="hero-in mt-10 lg:my-auto">
            <p class="display">Run your organization on six sections, one week at a time.</p>
            <p class="mt-4 max-w-[46ch] text-ink-secondary lg:mt-6 lg:text-[17px] lg:leading-7">Everyone sees the same direction, numbers and problems, and each team works through them in its Weekly Meeting.</p>
        </div>
        <ol class="hidden max-w-[560px] lg:block" aria-label="The six sections">
            @foreach ($sections as [$name, $tagline])
                <li class="flex items-baseline justify-between gap-6 border-t border-line py-3 last:border-b">
                    <span class="font-medium">{{ $name }}</span>
                    <span class="text-right text-small text-ink-muted">{{ $tagline }}</span>
                </li>
            @endforeach
        </ol>
    </header>
    <main id="main" class="relative flex justify-center px-4 py-8 md:justify-start md:px-6 lg:min-h-screen lg:items-center lg:justify-center lg:px-12">
        <div class="glass glass-card materialize w-full max-w-[420px] p-6 md:p-8">{{ $slot }}</div>
    </main>
    <x-toast />
</body>
</html>
