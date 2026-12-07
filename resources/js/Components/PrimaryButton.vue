<script setup>
defineProps({
    type: {
        type: String,
        default: 'submit',
    },
});
</script>

<template>
    <button :type="type" class="pill-btn focus:outline-none focus:ring-2 focus:ring-ink focus:ring-offset-2 disabled:opacity-50">
        <slot />
    </button>
</template>
