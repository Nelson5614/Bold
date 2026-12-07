<template>
    <div ref="root" class="site">
        <div class="site-header-bar" aria-hidden="true"></div>
        <SiteHeader />
        <main class="site-main">
            <!-- Rebuilt pages manage their own full-bleed layout; others get a padded container -->
            <slot v-if="bare"></slot>
            <div v-else class="container-site pt-32 sm:pt-40">
                <slot></slot>
            </div>
        </main>
        <SiteFooter />
    </div>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from "vue";
import SiteHeader from "@/Components/Couture/SiteHeader.vue";
import SiteFooter from "@/Components/Couture/SiteFooter.vue";
import { initSite } from "@/couture";

defineProps({
    bare: { type: Boolean, default: false },
});

const root = ref(null);
let cleanup = () => {};

onMounted(() => {
    cleanup = initSite(root.value);
});
onUnmounted(() => cleanup());
</script>
