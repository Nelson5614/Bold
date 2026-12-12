<script setup>
// Mirrors resources/views/partials/site-footer.blade.php
import { computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import SocialLinks from "./SocialLinks.vue";

const page = usePage();
const whatsapp = computed(() => page.props.socials?.find((social) => social.key === "whatsapp"));
const year = new Date().getFullYear();
</script>

<template>
    <footer class="site-footer">
        <h2 class="outro-word" data-letters aria-label="Bold Couture">
            <span class="outro-line">Bold</span>
            <span class="outro-line outro-line--italic">Couture</span>
        </h2>
        <p class="outro-slogan">Dress bold. Live stylish.</p>
        <div class="outro-ctas">
            <Link :href="route('products.index')" class="pill-btn pill-btn--light" data-magnetic data-cursor="Shop">Shop the collection</Link>
            <Link :href="route('contact')" class="pill-btn pill-btn--ghost" data-magnetic data-cursor="Say hi">Get in touch</Link>
        </div>
        <div class="outro-grid">
            <div>
                <p class="outro-label">Studio</p>
                <p>Lithabaneng Mahlabatheng<br>Maseru 100, Lesotho</p>
            </div>
            <div>
                <p class="outro-label">Contact</p>
                <p>
                    <template v-if="whatsapp"><a :href="whatsapp.url" target="_blank" rel="noopener">WhatsApp {{ whatsapp.handle }}</a><br></template>
                    <a href="mailto:info@boldcouture.co.ls">info@boldcouture.co.ls</a>
                </p>
            </div>
            <div>
                <p class="outro-label">Explore</p>
                <p>
                    <Link :href="route('products.index')">Shop</Link> ·
                    <a :href="route('about')">About</a> ·
                    <Link :href="route('contact')">Contact</Link>
                </p>
            </div>
            <div>
                <p class="outro-label">Legal</p>
                <p><Link :href="route('privacy')">Privacy</Link> · <Link :href="route('terms')">Terms</Link></p>
            </div>
        </div>
        <SocialLinks />
        <p class="outro-copy">&copy; {{ year }} Bold Couture. Elevating fashion with timeless elegance and bold statements.</p>
    </footer>
</template>
