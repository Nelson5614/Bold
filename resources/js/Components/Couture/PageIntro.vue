<script setup>
// Big editorial heading used at the top of every storefront page
defineProps({
    label: { type: String, default: "" },
    title: { type: String, required: true },
    accent: { type: String, default: "" }, // italic serif word after the title
    sub: { type: String, default: "" },
});
</script>

<template>
    <section class="page-intro">
        <p v-if="label" class="section-label" data-reveal>{{ label }}</p>
        <div class="page-intro-row">
            <h1 class="page-intro-title" data-reveal>
                {{ title }}<template v-if="accent"> <em>{{ accent }}</em></template>
            </h1>
            <div v-if="sub || $slots.default" class="grid gap-4 justify-items-start" data-reveal>
                <p v-if="sub" class="page-intro-sub">{{ sub }}</p>
                <slot />
            </div>
        </div>
    </section>
</template>
