<script setup>
// Mirrors resources/views/partials/site-header.blade.php
import { computed, onUnmounted, ref, watch } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import SocialLinks from "./SocialLinks.vue";

const page = usePage();
const user = computed(() => page.props.auth?.user);
const cartCount = computed(() => page.props.cart?.data?.count ?? 0);
const menuOpen = ref(false);

const navLinks = [
    { label: "Shop", route: "products.index", active: "products.*" },
    { label: "Contact", route: "contact", active: "contact" },
];

watch(menuOpen, (open) => document.documentElement.classList.toggle("menu-open", open));
onUnmounted(() => document.documentElement.classList.remove("menu-open"));

const onKeydown = (event) => {
    if (event.key === "Escape") menuOpen.value = false;
};
window.addEventListener("keydown", onKeydown);
onUnmounted(() => window.removeEventListener("keydown", onKeydown));

const logout = () => router.post(route("logout"));
</script>

<template>
    <a :href="route('home')" class="site-logo-link" aria-label="Bold Couture home">
        <img src="/images/brand/logo-mark.png" alt="" class="site-logo" width="44" height="44" data-magnetic />
    </a>
    <header class="site-header">
        <!-- Home and About are Blade pages, so plain <a> for a full page load -->
        <a :href="route('home')" class="site-brand" tabindex="-1" aria-hidden="true">
            <span class="site-wordmark">Bold&nbsp;Couture</span>
        </a>
        <nav class="site-nav" aria-label="Main">
            <Link :href="route('products.index')" class="nav-desktop" data-magnetic
                  :aria-current="route().current('products.*') ? 'page' : null">Shop</Link>
            <a :href="route('about')" class="nav-desktop" data-magnetic>About</a>
            <Link :href="route('contact')" class="nav-desktop" data-magnetic
                  :aria-current="route().current('contact') ? 'page' : null">Contact</Link>
            <Link v-if="user" :href="route('orders.index')" class="nav-account" data-magnetic
                  :aria-current="route().current('orders.*') ? 'page' : null">Account</Link>
            <Link v-else :href="route('login')" class="nav-account" data-magnetic
                  :aria-current="route().current('login') ? 'page' : null">Log in</Link>
            <Link :href="route('cart.view')" data-magnetic
                  :aria-current="route().current('cart.*') ? 'page' : null">Bag ({{ cartCount }})</Link>
            <button type="button" aria-controls="site-menu" :aria-expanded="menuOpen" data-magnetic @click="menuOpen = !menuOpen">
                {{ menuOpen ? 'Close' : 'Menu' }}
            </button>
        </nav>
    </header>

    <div id="site-menu" class="site-menu" :class="{ 'is-open': menuOpen }" :aria-hidden="!menuOpen" @click.self="menuOpen = false">
        <nav class="site-menu-links" aria-label="Menu">
            <a :href="route('home')" style="--i: 0"><span>Home</span></a>
            <Link :href="route('products.index')" style="--i: 1" @click="menuOpen = false"><span>Shop</span></Link>
            <a :href="route('about')" style="--i: 2"><span>About</span></a>
            <Link :href="route('contact')" style="--i: 3" @click="menuOpen = false"><span>Contact</span></Link>
            <Link :href="route('cart.view')" style="--i: 4" @click="menuOpen = false"><span>Bag ({{ cartCount }})</span></Link>
        </nav>
        <div class="site-menu-meta">
            <div class="site-menu-account">
                <template v-if="user">
                    <Link :href="route('profile.show')" @click="menuOpen = false">Profile</Link>
                    <Link :href="route('orders.index')" @click="menuOpen = false">My orders</Link>
                    <button type="button" @click="logout">Log out</button>
                </template>
                <template v-else>
                    <Link :href="route('login')" @click="menuOpen = false">Log in</Link>
                    <Link :href="route('register')" @click="menuOpen = false">Register</Link>
                </template>
            </div>
            <div class="site-menu-account">
                <a href="mailto:info@boldcouture.co.ls">info@boldcouture.co.ls</a>
                <SocialLinks />
            </div>
        </div>
    </div>
</template>
