@props(['symbol' => false])
{{-- Drawn from .jez/logo/kit (harmonic-horizontal.svg); currentColor lets it follow light and dark. --}}
@if ($symbol)
<svg xmlns="http://www.w3.org/2000/svg" viewBox="-2 30 213 182" role="img" aria-label="Harmonic" {{ $attributes->merge(['class' => 'block w-auto']) }}>
    <g fill="currentColor"><rect x="0" y="57" width="24" height="108" rx="12"/><rect x="37" y="42" width="24" height="108" rx="12"/><rect x="74" y="57" width="24" height="108" rx="12"/><rect x="111" y="87" width="24" height="108" rx="12"/><rect x="148" y="102" width="24" height="108" rx="12"/><rect x="185" y="87" width="24" height="108" rx="12"/></g>
</svg>
@else
<svg xmlns="http://www.w3.org/2000/svg" viewBox="-2 30 1304 182" role="img" aria-label="Harmonic" {{ $attributes->merge(['class' => 'block w-auto']) }}>
    <g fill="currentColor"><rect x="0" y="57" width="24" height="108" rx="12"/><rect x="37" y="42" width="24" height="108" rx="12"/><rect x="74" y="57" width="24" height="108" rx="12"/><rect x="111" y="87" width="24" height="108" rx="12"/><rect x="148" y="102" width="24" height="108" rx="12"/><rect x="185" y="87" width="24" height="108" rx="12"/></g>
    <path transform="translate(273 0)" d="M12 44V188M116 44V188M12 114H116M166 140A50 50 0 1 0 266 140A50 50 0 1 0 166 140M266 92V188M324 188V128A36 36 0 0 1 360 92M414 188V126A34 34 0 0 1 482 126V188M482 126A34 34 0 0 1 550 126V188M600 140A50 50 0 1 0 700 140A50 50 0 1 0 600 140M750 188V128A36 36 0 0 1 822 128V188M880 92V188M880 50V50M1015.36 104.64A50 50 0 1 0 1015.36 175.36" fill="none" stroke="currentColor" stroke-width="24" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
@endif
