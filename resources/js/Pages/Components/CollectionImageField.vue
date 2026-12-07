<script setup>
// Single photo picker for collections: click or drag & drop, with preview.
import { computed, onBeforeUnmount, ref, watch } from "vue";

const props = defineProps({
  modelValue: { type: [File, null], default: null }, // newly chosen file
  currentUrl: { type: String, default: null },       // photo already saved (edit form)
  removed: { type: Boolean, default: false },         // current photo marked for removal
  error: { type: String, default: "" },
});
const emit = defineEmits(["update:modelValue", "update:removed"]);

const input = ref(null);
const dragging = ref(false);
const previewUrl = ref(null);

watch(() => props.modelValue, (file) => {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
  previewUrl.value = file ? URL.createObjectURL(file) : null;
});
onBeforeUnmount(() => previewUrl.value && URL.revokeObjectURL(previewUrl.value));

const shown = computed(() => previewUrl.value || (!props.removed ? props.currentUrl : null));

const pick = (file) => {
  if (!file) return;
  emit("update:modelValue", file);
  emit("update:removed", false);
};
const onDrop = (event) => {
  dragging.value = false;
  pick(event.dataTransfer.files[0]);
};
const clear = () => {
  if (props.modelValue) {
    emit("update:modelValue", null);
    if (input.value) input.value.value = "";
  } else if (props.currentUrl) {
    emit("update:removed", true);
  }
};
</script>

<template>
  <div>
    <label class="block text-sm font-medium text-gray-700 mb-2">Photo</label>

    <div v-if="shown" class="relative w-full max-w-sm overflow-hidden rounded-2xl bg-gray-100 ring-1 ring-gray-900/5">
      <img :src="shown" alt="Collection photo" class="aspect-[4/3] w-full object-cover" />
      <div class="absolute inset-x-3 bottom-3 flex gap-2">
        <button type="button" class="rounded-full bg-white/90 px-3 py-1.5 text-xs font-medium text-gray-900 hover:bg-white" @click="input.click()">Replace</button>
        <button type="button" class="rounded-full bg-white/90 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-white" @click="clear">Remove photo</button>
      </div>
    </div>

    <button
      v-else
      type="button"
      class="flex w-full max-w-sm flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-6 py-10 text-center transition-colors"
      :class="dragging ? 'border-gray-900 bg-gray-50' : 'border-gray-300 hover:border-gray-400'"
      @click="input.click()"
      @dragover.prevent="dragging = true"
      @dragleave.prevent="dragging = false"
      @drop.prevent="onDrop"
    >
      <svg class="h-8 w-8 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0022.5 18.75V5.25A2.25 2.25 0 0020.25 3H3.75A2.25 2.25 0 001.5 5.25v13.5A2.25 2.25 0 003.75 21z" /></svg>
      <span class="text-sm font-medium text-gray-900">Click to upload or drag a photo here</span>
      <span class="text-xs text-gray-500">JPG, PNG or WebP, up to 5 MB. Shown on the home page.</span>
    </button>

    <input ref="input" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="pick($event.target.files[0])" />
    <p v-if="error" class="mt-1 text-sm text-red-600">{{ error }}</p>
  </div>
</template>
