{{-- Shared big-letter footer. Mirrors resources/js/Components/Couture/SiteFooter.vue --}}
@php $whatsapp = \App\Models\Setting::whatsappUrl(); @endphp
<footer class="site-footer">
    <h2 class="outro-word" data-letters aria-label="Bold Couture">
        <span class="outro-line">Bold</span>
        <span class="outro-line outro-line--italic">Couture</span>
    </h2>
    <p class="outro-slogan">Dress bold. Live stylish.</p>
    <div class="outro-ctas">
        <a href="{{ route('products.index') }}" class="pill-btn pill-btn--light" data-magnetic data-cursor="Shop">Shop the collection</a>
        <a href="{{ route('contact') }}" class="pill-btn pill-btn--ghost" data-magnetic data-cursor="Say hi">Get in touch</a>
    </div>
    <div class="outro-grid">
        <div>
            <p class="outro-label">Studio</p>
            <p>Lithabaneng Mahlabatheng<br>Maseru 100, Lesotho</p>
        </div>
        <div>
            <p class="outro-label">Contact</p>
            <p>
                @if ($whatsapp)
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener">WhatsApp {{ \App\Models\Setting::whatsappDisplay() }}</a><br>
                @endif
                <a href="mailto:info@boldcouture.co.ls">info@boldcouture.co.ls</a>
            </p>
        </div>
        <div>
            <p class="outro-label">Explore</p>
            <p><a href="{{ route('products.index') }}">Shop</a> · <a href="{{ route('about') }}">About</a> · <a href="{{ route('contact') }}">Contact</a></p>
        </div>
        <div>
            <p class="outro-label">Legal</p>
            <p><a href="{{ route('privacy') }}">Privacy</a> · <a href="{{ route('terms') }}">Terms</a></p>
        </div>
    </div>
    @include('partials.social-links')
    <p class="outro-copy">&copy; {{ date('Y') }} Bold Couture. Elevating fashion with timeless elegance and bold statements.</p>
</footer>
