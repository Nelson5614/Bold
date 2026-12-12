<script setup>
// Mirrors resources/views/partials/social-links.blade.php
// Only platforms filled in under Admin > Contact & social are shared, so empty ones never render.
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import icons from "@/../data/social-icons.json";

const props = defineProps({
    exclude: { type: Array, default: () => [] },
});

const page = usePage();
const links = computed(() => (page.props.socials ?? []).filter((social) => !props.exclude.includes(social.key)));
</script>

<template>
    <ul v-if="links.length" class="social-links">
        <li v-for="social in links" :key="social.key">
            <a :href="social.url" target="_blank" rel="noopener" :aria-label="social.label" :title="social.label" data-magnetic>
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path :d="icons[social.key]" /></svg>
            </a>
        </li>
    </ul>
</template>
