<template>
  <header class="sticky top-0 z-30 bg-[#f5f5f2]/80 backdrop-blur-md border-b border-gray-200/60">
    <div class="flex items-center justify-between h-16 px-4 sm:px-6 lg:px-10">
      <div class="flex items-center gap-3">
        <button
          class="lg:hidden p-2 -ml-2 rounded-xl text-gray-500 hover:text-gray-900 hover:bg-white"
          @click="$emit('toggle-sidebar')"
        >
          <span class="sr-only">Open sidebar</span>
          <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
        </button>
        <p class="text-sm text-gray-500">{{ today }}</p>
      </div>

      <div class="flex items-center gap-2 sm:gap-3">
        <Link
          :href="route('admin.products.index')"
          class="hidden sm:inline-flex items-center gap-1.5 rounded-xl bg-gray-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-black transition-colors"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
          New product
        </Link>

        <!-- User menu -->
        <div ref="menu" class="relative">
          <button
            class="flex items-center gap-2.5 rounded-xl p-1.5 pr-2.5 hover:bg-white transition-colors"
            @click="menuOpen = !menuOpen"
          >
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-900 text-xs font-semibold text-white">
              {{ initials }}
            </span>
            <span class="hidden md:block text-sm font-medium text-gray-700">{{ user.name }}</span>
            <svg class="hidden md:block w-4 h-4 text-gray-400 transition-transform" :class="{ 'rotate-180': menuOpen }" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
          </button>

          <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0 translate-y-1"
            leave-active-class="transition duration-100 ease-in"
            leave-to-class="opacity-0 translate-y-1"
          >
            <div v-if="menuOpen" class="absolute right-0 mt-2 w-60 rounded-2xl bg-white p-2 shadow-xl ring-1 ring-gray-900/5">
              <div class="px-3 py-2.5">
                <p class="text-sm font-medium text-gray-900">{{ user.name }}</p>
                <p class="text-xs text-gray-500 truncate">{{ user.email }}</p>
              </div>
              <div class="my-1 h-px bg-gray-100" />
              <a :href="route('home')" target="_blank" rel="noopener" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                View storefront
              </a>
              <Link :href="route('admin.logout')" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-red-600 hover:bg-red-50">
                Sign out
              </Link>
            </div>
          </Transition>
        </div>
      </div>
    </div>
  </header>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from "vue";
import { Link, usePage } from "@inertiajs/vue3";

defineEmits(["toggle-sidebar"]);

const user = computed(() => usePage().props.auth.user);
const initials = computed(() =>
  user.value.name
    .split(" ")
    .map((part) => part[0])
    .slice(0, 2)
    .join("")
    .toUpperCase()
);

const today = new Date().toLocaleDateString("en-GB", { weekday: "long", day: "numeric", month: "long" });

const menuOpen = ref(false);
const menu = ref(null);
const closeOnOutsideClick = (event) => {
  if (menu.value && !menu.value.contains(event.target)) {
    menuOpen.value = false;
  }
};
onMounted(() => document.addEventListener("click", closeOnOutsideClick));
onUnmounted(() => document.removeEventListener("click", closeOnOutsideClick));
</script>
