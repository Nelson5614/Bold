<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Bold Couture – handcrafted satin pyjamas, bonnets, crochet and Seshoeshoe accessories from Maseru, Lesotho.">
    <title>Bold Couture – Dress bold. Live stylish.</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=syne:600,700,800|bodoni-moda:400i,500i|figtree:300,400,500&display=swap" rel="stylesheet" />
    <link rel="preload" as="image" href="{{ $looks[0]['image'] }}">

    {{-- The loader only shows when JS runs, so the page never gets stuck behind it --}}
    <script>document.documentElement.classList.add('js')</script>

    @vite(['resources/css/app.css', 'resources/js/home.js'])
</head>
@php
    $first = $looks[0];
@endphp
<body class="bc-exp is-loading" style="--bg: {{ $first['bg'] }}; --word: {{ $first['word'] }}; --ink: {{ $first['ink'] }};">

<script id="looks-data" type="application/json">@json($looks)</script>

{{-- Loader --}}
<div id="loader" aria-hidden="true">
    <div class="loader-inner">
        <p class="loader-brand">Bold Couture</p>
        <p class="loader-count"><span data-counter>000</span></p>
        <p class="loader-sub">Dress bold. Live stylish.</p>
    </div>
</div>

<div class="site-header-bar" aria-hidden="true"></div>
@include('partials.site-header')

<main>
    {{-- ============ HERO: the satin stage ============ --}}
    <section id="hero" class="hero" data-cursor="Next" aria-label="Satin pyjama colourways">
        <div class="hero-bg" id="heroBg" style="background: {{ $first['bg'] }}"></div>
        <div class="hero-reveal" id="heroReveal"></div>

        <div class="hero-word hero-word--back" aria-hidden="true">
            <div class="word-clip"><span class="word word--fill" data-word style="--chars: {{ mb_strlen($first['name']) }}">{{ $first['name'] }}</span></div>
        </div>

        <div class="stage" id="stage">
            <img class="echo" data-echo src="{{ $first['image'] }}" alt="" aria-hidden="true">
            <img class="echo" data-echo src="{{ $first['image'] }}" alt="" aria-hidden="true">
            <div class="tilt" id="tilt">
                <div class="float" id="float">
                    <div class="garment" id="garment">
                        <img id="garmentImg" src="{{ $first['image'] }}" alt="Bold Couture satin pyjama set in {{ trim($first['name'] . ' ' . $first['detail']) }}">
                        <div class="sheen" id="sheen" style="--mask: url('{{ $first['image'] }}')"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="hero-meta">
            <p class="hero-name" data-look-name>{{ $first['name'] }}</p>
            <p class="hero-detail" data-look-detail>{{ $first['detail'] }}</p>
            <a href="{{ $first['product_url'] }}" class="pill-btn" data-shop-link data-magnetic data-cursor="Shop">
                <span data-shop-label>{{ $first['price'] ? 'Shop this set · ' . $first['price'] : 'Shop the collection' }}</span>
            </a>
        </div>

        <div class="hero-swatches" role="group" aria-label="Choose a colourway">
            @foreach ($looks as $i => $look)
                <button type="button" class="swatch" data-swatch="{{ $i }}" data-cursor=""
                        style="--swatch: {{ $look['swatch'] }}"
                        aria-label="{{ $look['name'] }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}"></button>
            @endforeach
        </div>

    </section>

    {{-- ============ STATEMENT: a small window onto the workshop grows to fill the screen ============ --}}
    <section id="statement" class="statement">
        <div class="statement-sticky">
            <h2 class="statement-line statement-line--top" data-st-top>Dress bold.</h2>

            <div class="statement-frame" data-st-frame>
                <img src="{{ asset('images/brand/bg.jpg') }}" alt="Close-up of a sewing machine in the Bold Couture studio" data-st-image>
                <div class="statement-shade" data-st-shade></div>
                <div class="statement-copy" data-st-copy>
                    <p>Handcrafted elegance in every piece. From satin robes to crochet accessories, discover our collection of artisanal loungewear and statement pieces.</p>
                    <a href="{{ route('products.index') }}" class="pill-btn pill-btn--light" data-magnetic data-cursor="Shop">Shop the collection</a>
                </div>
            </div>

            <p class="statement-line statement-line--bottom" data-st-bottom>Live stylish.</p>
        </div>
    </section>

    {{-- ============ COLLECTIONS: bento grid, photos from the admin, black & white until you hover ============ --}}
    <section id="collections" class="cats">
        <h2 class="sec-title" data-reveal>Shop by <em>collection</em></h2>
        <div class="cats-grid">
            @foreach ($collections as $i => $collection)
                <a href="{{ route('collections.show', $collection['slug']) }}"
                   class="cat-tile cat-tile--{{ $i + 1 }} {{ $collection['image'] ? '' : 'cat-tile--empty' }}" data-cursor="Shop">
                    @if ($collection['image'])
                        <img src="{{ $collection['image'] }}" alt="{{ $collection['name'] }}" loading="lazy">
                    @endif
                    <span class="cat-meta">
                        <span class="cat-name">{{ $collection['name'] }}</span>
                        <span class="cat-count">
                            {{ $collection['count'] ? $collection['count'] . ' ' . ($collection['count'] === 1 ? 'piece' : 'pieces') : 'Coming soon' }}
                        </span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ============ LINE-UP: the pyjama sets on a runway, pinned horizontal scroll ============ --}}
    <section id="lineup" class="lineup">
        <div class="lineup-head">
            <h2 class="sec-title">Pick your <em>colour</em></h2>
        </div>
        <div class="lineup-viewport">
            <div class="lineup-track" data-track>
                @foreach ($looks as $i => $look)
                    <button type="button" class="look-card" data-try="{{ $i }}" data-cursor="Try on">
                        <span class="look-num" aria-hidden="true">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="look-floor" aria-hidden="true"></span>
                        <img class="look-img" src="{{ $look['image'] }}" alt="Satin pyjama set in {{ trim($look['name'] . ' ' . $look['detail']) }}" loading="lazy">
                        <span class="look-caption">
                            <span class="look-name">{{ $look['name'] }}</span>
                            @if ($look['detail'])
                                <span class="look-detail">{{ $look['detail'] }}</span>
                            @endif
                            @if ($look['price'])
                                <span class="look-price">{{ $look['price'] }}</span>
                            @endif
                        </span>
                    </button>
                @endforeach
                <a href="{{ route('products.index') }}" class="look-end" data-cursor="Shop">
                    <span>See every<br><em>piece</em> →</span>
                </a>
            </div>
        </div>
    </section>

    {{-- ============ MARQUEE: reacts to scroll speed and direction ============ --}}
    <section class="marquee" aria-hidden="true">
        @foreach ([false, true] as $outlined)
            <div class="marquee-row {{ $outlined ? 'marquee-row--outline' : '' }}" data-marquee>
                <div class="marquee-inner">
                    @for ($copy = 0; $copy < 2; $copy++)
                        <span class="marquee-chunk">
                            Dress bold <i>✦</i> Live stylish <i>✦</i> Satin <i>✦</i> Crochet <i>✦</i> Seshoeshoe <i>✦</i>
                        </span>
                    @endfor
                </div>
            </div>
        @endforeach
    </section>

    {{-- ============ EVERY PIECE: big photo on the left follows the list on the right ============ --}}
    <section id="index" class="index">
        <div class="index-head" data-reveal>
            <h2 class="sec-title">Every <em>piece</em></h2>
            <a href="{{ route('products.index') }}" class="pill-btn pill-btn--ghost" data-magnetic data-cursor="Shop">Shop all</a>
        </div>

        @php $lead = $products->first(); @endphp
        <div class="index-layout">
            @if ($lead)
                <div class="index-stage" aria-hidden="true">
                    <div class="index-stage-frame">
                        <img data-stage-image src="{{ asset($lead->product_images->first()?->image ?? 'images/brand/logo.jpg') }}" alt="">
                    </div>
                    <div class="index-stage-caption">
                        <span class="index-stage-meta" data-stage-collection>{{ $lead->collection?->name }}</span>
                        <span class="index-stage-title" data-stage-title>{{ $lead->title }}</span>
                        <span class="index-stage-price" data-stage-price>M{{ number_format($lead->price, 2) }}</span>
                    </div>
                </div>
            @endif

            <ol class="index-list">
                @foreach ($products as $i => $product)
                    @php $image = asset($product->product_images->first()?->image ?? 'images/brand/logo.jpg'); @endphp
                    <li>
                        <a href="{{ route('products.show', $product->public_id) }}"
                           class="index-row {{ $i === 0 ? 'is-active' : '' }}"
                           data-image="{{ $image }}"
                           data-title="{{ $product->title }}"
                           data-collection="{{ $product->collection?->name }}"
                           data-price="M{{ number_format($product->price, 2) }}"
                           data-cursor="View">
                            <span class="index-no">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <img class="index-thumb" src="{{ $image }}" alt="" loading="lazy">
                            <span class="index-main">
                                <span class="index-title">{{ $product->title }}</span>
                                <span class="index-cat">
                                    {{ $product->collection?->name }}{{ $product->colours_count > 1 ? ' · ' . $product->colours_count . ' colours' : '' }}
                                </span>
                            </span>
                            <span class="index-price">M{{ number_format($product->price, 2) }}</span>
                            <span class="index-arrow" aria-hidden="true">→</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

</main>

@include('partials.site-footer')

</body>
</html>
