{{-- Shared storefront header + full-screen menu. Mirrors resources/js/Components/Couture/SiteHeader.vue --}}
@php
    $cartCount = \App\Helpers\Cart::getCount();
    $navLinks = [
        ['label' => 'Shop', 'route' => 'products.index', 'active' => 'products.*'],
        ['label' => 'About', 'route' => 'about', 'active' => 'about'],
        ['label' => 'Contact', 'route' => 'contact', 'active' => 'contact'],
    ];
@endphp

{{-- Logo sits outside the blended header so it keeps its real colours --}}
<a href="{{ route('home') }}" class="site-logo-link" aria-label="Bold Couture home">
    <img src="{{ asset('images/brand/logo-mark.png') }}" alt="" class="site-logo" width="44" height="44" data-magnetic>
</a>
<header class="site-header">
    <a href="{{ route('home') }}" class="site-brand" tabindex="-1" aria-hidden="true">
        <span class="site-wordmark">Bold&nbsp;Couture</span>
    </a>
    <nav class="site-nav" aria-label="Main">
        @foreach ($navLinks as $link)
            <a href="{{ route($link['route']) }}" class="nav-desktop" data-magnetic
               @if (request()->routeIs($link['active'])) aria-current="page" @endif>{{ $link['label'] }}</a>
        @endforeach
        @auth
            <a href="{{ route('orders.index') }}" class="nav-account" data-magnetic>Account</a>
        @else
            <a href="{{ route('login') }}" class="nav-account" data-magnetic>Log in</a>
        @endauth
        <a href="{{ route('cart.view') }}" data-magnetic>Bag ({{ $cartCount }})</a>
        <button type="button" data-menu-toggle aria-controls="site-menu" aria-expanded="false" data-magnetic>
            <span data-menu-label>Menu</span>
        </button>
    </nav>
</header>

<div id="site-menu" class="site-menu" aria-hidden="true">
    <nav class="site-menu-links" aria-label="Menu">
        <a href="{{ route('home') }}" style="--i: 0"><span>Home</span></a>
        <a href="{{ route('products.index') }}" style="--i: 1"><span>Shop</span></a>
        <a href="{{ route('about') }}" style="--i: 2"><span>About</span></a>
        <a href="{{ route('contact') }}" style="--i: 3"><span>Contact</span></a>
        <a href="{{ route('cart.view') }}" style="--i: 4"><span>Bag ({{ $cartCount }})</span></a>
    </nav>
    <div class="site-menu-meta">
        <div class="site-menu-account">
            @auth
                <a href="{{ route('profile.show') }}">Profile</a>
                <a href="{{ route('orders.index') }}">My orders</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Log out</button>
                </form>
            @else
                <a href="{{ route('login') }}">Log in</a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}">Register</a>
                @endif
            @endauth
        </div>
        <div class="site-menu-account">
            <a href="mailto:info@boldcouture.co.ls">info@boldcouture.co.ls</a>
            @include('partials.social-links')
        </div>
    </div>
</div>
