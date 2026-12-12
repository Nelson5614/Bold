<script setup>
import { Head, useForm } from "@inertiajs/vue3";
import AdminLayout from "@/Pages/Components/AdminLAyout.vue";
import icons from "@/../data/social-icons.json";

const props = defineProps({
  values: Object, // { whatsapp: '26659818064', instagram: '', ... }
});

const form = useForm({ ...props.values });

const fields = [
  { key: "whatsapp", label: "WhatsApp number", placeholder: "+266 5981 8064", hint: "Your main contact channel. Include the country code; 8-digit Lesotho numbers get +266 added.", type: "tel" },
  { key: "instagram", label: "Instagram", placeholder: "https://instagram.com/boldcouture" },
  { key: "facebook", label: "Facebook", placeholder: "https://facebook.com/boldcouture" },
  { key: "tiktok", label: "TikTok", placeholder: "https://tiktok.com/@boldcouture" },
  { key: "x", label: "X (Twitter)", placeholder: "https://x.com/boldcouture" },
  { key: "youtube", label: "YouTube", placeholder: "https://youtube.com/@boldcouture" },
  { key: "pinterest", label: "Pinterest", placeholder: "https://pinterest.com/boldcouture" },
];

// After saving, show the values as stored (e.g. "5981 8064" becomes "26659818064")
const save = () =>
  form.post(route("admin.social.update"), {
    preserveScroll: true,
    onSuccess: () => {
      form.defaults({ ...props.values });
      form.reset();
    },
  });
</script>

<template>
  <Head title="Contact & social" />
  <AdminLayout>
    <div class="mb-8">
      <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight">Contact &amp; social</h1>
      <p class="mt-1 text-sm text-gray-500">Leave a field empty and its icon won't show anywhere on the store.</p>
    </div>

    <div v-if="$page.props.flash.success" class="mb-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $page.props.flash.success }}</div>

    <form class="max-w-3xl rounded-2xl bg-white p-6 ring-1 ring-gray-900/5" @submit.prevent="save">
      <ul class="divide-y divide-gray-100">
        <li v-for="field in fields" :key="field.key" class="flex items-start gap-4 py-5 first:pt-0 last:pb-0">
          <span
            class="mt-7 flex h-10 w-10 flex-none items-center justify-center rounded-xl transition"
            :class="form[field.key] ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-400'"
            :title="form[field.key] ? 'Shown on the store' : 'Hidden on the store'"
          >
            <svg viewBox="0 0 24 24" class="h-5 w-5" fill="currentColor" aria-hidden="true"><path :d="icons[field.key]" /></svg>
          </span>
          <div class="flex-1 min-w-0">
            <label :for="`social-${field.key}`" class="flex items-center justify-between text-sm font-medium text-gray-900">
              {{ field.label }}
              <span class="text-xs font-normal" :class="form[field.key] ? 'text-emerald-700' : 'text-gray-400'">{{ form[field.key] ? 'Shown' : 'Hidden' }}</span>
            </label>
            <input
              :id="`social-${field.key}`"
              v-model.trim="form[field.key]"
              :type="field.type ?? 'url'"
              :placeholder="field.placeholder"
              class="mt-2 w-full rounded-xl border-gray-200 text-sm focus:border-gray-900 focus:ring-gray-900"
              :class="{ 'border-red-400': form.errors[field.key] }"
            />
            <p v-if="form.errors[field.key]" class="mt-1 text-xs text-red-600">{{ form.errors[field.key] }}</p>
            <p v-else-if="field.hint" class="mt-1 text-xs text-gray-500">{{ field.hint }}</p>
          </div>
        </li>
      </ul>

      <div class="mt-6 flex justify-end border-t border-gray-100 pt-6">
        <button type="submit" :disabled="form.processing" class="rounded-xl bg-gray-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-black disabled:opacity-50">
          {{ form.processing ? 'Saving…' : 'Save links' }}
        </button>
      </div>
    </form>
  </AdminLayout>
</template>
