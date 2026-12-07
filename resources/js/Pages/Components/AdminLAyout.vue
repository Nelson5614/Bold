<template>
  <div class="min-h-screen bg-[#f5f5f2] text-gray-900">
    <Sidebar :open="sidebarOpen" @close="sidebarOpen = false" />

    <div class="lg:pl-72">
      <Navbar @toggle-sidebar="sidebarOpen = !sidebarOpen" />

      <main class="px-4 sm:px-6 lg:px-10 py-6 lg:py-8">
        <slot />
      </main>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from "vue";
import { router } from "@inertiajs/vue3";
import { initFlowbite } from "flowbite";
import Sidebar from "./Sidebar.vue";
import Navbar from "./Navbar.vue";

const sidebarOpen = ref(false);

// Close the mobile drawer whenever we navigate
router.on("navigate", () => {
  sidebarOpen.value = false;
});

// Product list still uses Flowbite data-attribute dropdowns
onMounted(() => {
  initFlowbite();
});
</script>
