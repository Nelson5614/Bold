<script setup>
import { Link } from "@inertiajs/vue3";

defineProps({
    collections: { type: Array, default: () => [] },
    active: { type: String, default: "" }, // collection slug, or "" for All
});
</script>

<template>
    <nav class="flex flex-wrap gap-2" aria-label="Filter by collection">
        <Link
            :href="route('products.index')"
            class="pill-btn pill-btn--sm"
            :class="active ? 'pill-btn--ghost' : ''"
            :aria-current="active ? null : 'page'"
        >All</Link>
        <Link
            v-for="collection in collections"
            :key="collection.id"
            :href="route('collections.show', collection.slug)"
            class="pill-btn pill-btn--sm"
            :class="active === collection.slug ? '' : 'pill-btn--ghost'"
            :aria-current="active === collection.slug ? 'page' : null"
        >{{ collection.name }}</Link>
    </nav>
</template>
