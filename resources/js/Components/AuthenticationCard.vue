<script setup>
import UserLayout from '@/Pages/User/Layouts/UserLayout.vue';
</script>

<template>
    <UserLayout>
        <div class="flex flex-col items-center pb-10">
            <div class="mb-8">
                <slot name="logo" />
            </div>

            <div class="panel w-full sm:max-w-md p-8 sm:p-10">
                <slot />
            </div>
        </div>
    </UserLayout>
</template>
