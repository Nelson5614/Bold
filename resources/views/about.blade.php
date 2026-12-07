@extends('layouts.user')

@section('title', 'About Us - Bold Couture')

@section('content')

<section class="page-intro">
    <div class="page-intro-row">
        <h1 class="page-intro-title" data-reveal>Our <em>story</em></h1>
        <p class="page-intro-sub" data-reveal>Crafting dreams since 2016.</p>
    </div>
</section>

{{-- Founder --}}
<section class="container-site grid lg:grid-cols-2 gap-10 lg:gap-20 items-end">
    <div class="p-card-media" data-reveal>
        <img src="{{ asset('images/brand/founder.jpg') }}" alt="Tebello Zacharia, Founder & Creative Director">
    </div>
    <div class="pb-4" data-reveal>
        <h2 class="font-display font-extrabold uppercase tracking-tighter leading-[0.9] text-[clamp(2.4rem,6vw,5.5rem)]">Tebello<br>Zacharia</h2>
        <p class="font-serif italic text-2xl text-smoke mt-4">Founder &amp; Creative Director</p>
        <p class="mt-8 text-lg font-light leading-relaxed max-w-xl text-gray-700">
            Bold Couture was founded by Miss Tebello Zacharia in 2016, with a vision to redefine luxury through handcrafted accessories and loungewear.
        </p>
    </div>
</section>

{{-- Values --}}
<section class="container-site mt-[18vh]">
    <div class="mb-10" data-reveal>
        <p class="section-label">Core values</p>
    </div>
    <ol class="border-t border-black/15" data-reveal-group>
        @foreach (['Quality Craftsmanship', 'Innovation in Design', 'Customer Satisfaction', 'Sustainable Practices', 'Continuous Growth'] as $i => $value)
            <li class="group flex items-baseline gap-6 border-b border-black/15 py-5 transition-[padding] duration-500 hover:pl-4">
                <span class="text-xs tracking-[0.15em] text-smoke w-10">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                <span class="font-display font-bold uppercase tracking-tight text-[clamp(1.5rem,4vw,3.4rem)] leading-none">{{ $value }}</span>
            </li>
        @endforeach
    </ol>
</section>

{{-- Journey --}}
<section class="container-site mt-[18vh]">
    <div class="mb-10" data-reveal>
        <p class="section-label">Our journey</p>
    </div>
    <div class="grid sm:grid-cols-2 gap-4" data-reveal-group>
        <div class="panel--grey rounded-[28px] p-10 min-h-[280px] flex flex-col justify-between">
            <p class="section-label text-smoke">Foundation</p>
            <p class="font-display font-extrabold text-[clamp(4rem,10vw,9rem)] leading-none tracking-tighter">2016</p>
        </div>
        <div class="bg-ink text-paper rounded-[28px] p-10 min-h-[280px] flex flex-col justify-between">
            <p class="section-label opacity-60">Growing strong</p>
            <p class="font-serif italic text-[clamp(3rem,7vw,6.5rem)] leading-none">Today</p>
        </div>
    </div>
</section>

@endsection
