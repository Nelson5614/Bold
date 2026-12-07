<script setup>
import UserLayout from "./Layouts/UserLayout.vue";
import { Head, Link } from "@inertiajs/vue3";
import PageIntro from "@/Components/Couture/PageIntro.vue";
import ProductCard from "@/Components/Couture/ProductCard.vue";
import CollectionChips from "@/Components/Couture/CollectionChips.vue";
import { useAddToCart } from "@/Components/Couture/useAddToCart";

defineProps({
    collection: Object,
    products: Array,
    collections: Array,
});

const addToCart = useAddToCart();
</script>

<template>
    <Head :title="collection.name" />
    <UserLayout bare>
        <PageIntro :title="collection.name" :sub="collection.description">
            <CollectionChips :collections="collections" :active="collection.slug" />
        </PageIntro>

        <section class="container-site">
            <div v-if="products.length > 0" class="p-grid" data-reveal-group>
                <ProductCard v-for="product in products" :key="product.id" :product="product" @add="addToCart" />
            </div>
            <div v-else class="py-24 text-center">
                <p class="font-serif italic text-2xl text-smoke mb-8">Nothing here yet, new pieces are on their way.</p>
                <Link :href="route('products.index')" class="pill-btn">Browse everything</Link>
            </div>
        </section>
    </UserLayout>
</template>
