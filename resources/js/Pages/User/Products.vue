<script setup>
import UserLayout from "./Layouts/UserLayout.vue";
import { Head, Link } from "@inertiajs/vue3";
import PageIntro from "@/Components/Couture/PageIntro.vue";
import ProductCard from "@/Components/Couture/ProductCard.vue";
import CollectionChips from "@/Components/Couture/CollectionChips.vue";
import { useAddToCart } from "@/Components/Couture/useAddToCart";

defineProps({
    products: Object,
    collections: Array,
});

const addToCart = useAddToCart();
</script>

<template>
    <Head title="Shop" />
    <UserLayout bare>
        <PageIntro title="Our" accent="collection" sub="Handcrafted with love and precision in Maseru.">
            <CollectionChips :collections="collections" />
        </PageIntro>

        <section class="container-site">
            <div v-if="products.data.length > 0" class="p-grid" data-reveal-group>
                <ProductCard v-for="product in products.data" :key="product.id" :product="product" @add="addToCart" />
            </div>
            <p v-else class="py-24 text-center font-serif italic text-2xl text-smoke">New pieces are on their way.</p>

            <!-- Pagination -->
            <nav v-if="products.last_page > 1" class="mt-20 flex items-center justify-center gap-3" aria-label="Pagination">
                <Link v-if="products.prev_page_url" :href="products.prev_page_url" class="pill-btn pill-btn--ghost pill-btn--sm" preserve-scroll>← Previous</Link>
                <span class="text-sm tracking-[0.15em] uppercase text-smoke px-4">Page {{ products.current_page }} / {{ products.last_page }}</span>
                <Link v-if="products.next_page_url" :href="products.next_page_url" class="pill-btn pill-btn--ghost pill-btn--sm" preserve-scroll>Next →</Link>
            </nav>
        </section>
    </UserLayout>
</template>
