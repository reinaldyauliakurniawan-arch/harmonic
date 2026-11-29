{{-- Both buttons render; CSS shows the one that fits the current appearance, so it works when the theme follows the system. --}}
<form method="POST" action="{{ route('profile.theme') }}" {{ $attributes->merge(['class' => 'inline-flex']) }}>
    @csrf
    @method('PUT')
    <button name="theme" value="dark" class="icon-btn theme-to-dark" aria-label="Switch to dark appearance" title="Dark appearance"><x-icon name="moon" /></button>
    <button name="theme" value="light" class="icon-btn theme-to-light" aria-label="Switch to light appearance" title="Light appearance"><x-icon name="sun" /></button>
</form>
