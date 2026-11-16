<x-app title="Search">
    <x-page-header title="Search" description="Missions, milestones, problems, tasks, metrics, procedures, and events." />
    <form method="GET" role="search" class="mb-8 flex max-w-xl gap-2">
        <label for="search-q" class="sr-only">Search</label>
        <input id="search-q" name="q" type="search" value="{{ $term }}" class="input flex-1" placeholder="Search by title" maxlength="100" autofocus>
        <button class="btn btn-primary">Search</button>
    </form>
    @if (mb_strlen($term) < 2)
        <p class="text-ink-secondary">Type at least two characters.</p>
    @elseif (! $groups)
        <x-empty :heading="'Nothing matches '.$term" text="Search looks at titles, problem descriptions, and task outputs. Try a shorter word." />
    @else
        @foreach ($groups as $name => $rows)
            <section class="mb-8">
                <h2 class="subheading mb-2">{{ $name }}</h2>
                <ul class="rows">
                    @foreach ($rows->take($limit) as [$url, $title, $meta])
                        <li><a href="{{ $url }}" class="flex min-h-11 flex-col justify-center py-2 hover:bg-hover"><span class="font-medium">{{ $title }}</span><span class="text-small text-ink-secondary">{{ $meta }}</span></a></li>
                    @endforeach
                </ul>
                @if ($rows->count() > $limit)<p class="mt-2 text-small text-ink-secondary">Showing the first {{ $limit }}. Add another word to narrow it down.</p>@endif
            </section>
        @endforeach
    @endif
</x-app>
