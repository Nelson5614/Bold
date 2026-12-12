{{-- Social icons. Mirrors resources/js/Components/Couture/SocialLinks.vue; empty platforms never render --}}
@php
    $socials = \App\Models\Setting::socials();
    $socialIcons = once(fn () => json_decode(file_get_contents(resource_path('data/social-icons.json')), true));
@endphp
@if (count($socials))
    <ul class="social-links">
        @foreach ($socials as $social)
            <li>
                <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}" title="{{ $social['label'] }}" data-magnetic>
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $socialIcons[$social['key']] }}"/></svg>
                </a>
            </li>
        @endforeach
    </ul>
@endif
