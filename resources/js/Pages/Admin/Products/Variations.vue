<script setup>
import { computed, ref } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import AdminLayout from "@/Pages/Components/AdminLAyout.vue";

const props = defineProps({
  product: Object,
  colours: Array, // [{ key, id, name, image }]
  sizes: Array,   // ["S", "M", ...]
  stock: Object,  // { "<colourKey|none>|<size>": qty }
});

let newKey = 0;
const form = useForm({
  colours: props.colours.map((colour) => ({ ...colour, file: null, remove_image: false, preview: colour.image ? `/${colour.image}` : null })),
  sizes: [...props.sizes],
  stock: { ...props.stock },
});

// ---- Colours ----
const addColour = () => form.colours.push({ key: `new-${newKey++}`, id: null, name: "", image: null, file: null, remove_image: false, preview: null });
const removeColour = (index) => form.colours.splice(index, 1);
const pickPhoto = (colour, event) => {
  const file = event.target.files[0];
  if (!file) return;
  colour.file = file;
  colour.remove_image = false;
  colour.preview = URL.createObjectURL(file);
};
const clearPhoto = (colour) => {
  colour.file = null;
  colour.remove_image = true;
  colour.preview = null;
};

// ---- Sizes ----
const sizeInput = ref("");
const presets = ["XS", "S", "M", "L", "XL", "XXL"];
const addSize = (value = sizeInput.value) => {
  const size = value.trim().toUpperCase();
  if (size && !form.sizes.includes(size)) form.sizes.push(size);
  sizeInput.value = "";
};
const removeSize = (size) => (form.sizes = form.sizes.filter((s) => s !== size));

// ---- Stock grid: colours (or one plain row) × sizes (or one plain column) ----
const rows = computed(() => (form.colours.length ? form.colours.map((c) => ({ key: c.key, label: c.name || "New colour", preview: c.preview })) : [{ key: "none", label: "All", preview: null }]));
const columns = computed(() => (form.sizes.length ? form.sizes : [""]));
const stockKey = (rowKey, size) => `${rowKey}|${size}`;
const rowTotal = (rowKey) => columns.value.reduce((sum, size) => sum + Number(form.stock[stockKey(rowKey, size)] || 0), 0);
const hasVariations = computed(() => form.colours.length > 0 || form.sizes.length > 0);

const save = () => {
  form
    .transform((data) => ({
      colours: data.colours.map(({ key, id, name, file, remove_image }) => ({ key, id, name, file, remove_image })),
      sizes: data.sizes,
      // only send cells that belong to the current grid
      stock: Object.fromEntries(rows.value.flatMap((row) => columns.value.map((size) => [stockKey(row.key, size), Number(data.stock[stockKey(row.key, size)] || 0)]))),
    }))
    .post(route("admin.products.variations.update", props.product.id), { forceFormData: true, preserveScroll: true });
};
</script>

<template>
  <AdminLayout>
    <Head :title="`Colours & sizes · ${product.title}`" />

    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-8">
      <div>
        <Link :href="route('admin.products.index')" class="text-sm text-gray-500 hover:text-gray-900">← Products</Link>
        <h1 class="mt-2 text-2xl sm:text-3xl font-semibold tracking-tight">{{ product.title }}</h1>
        <p class="mt-1 text-sm text-gray-500">Colours, sizes and stock for each combination. Leave both empty for a product with no options.</p>
      </div>
      <a :href="route('products.show', product.public_id)" target="_blank" rel="noopener" class="rounded-xl bg-white px-4 py-2 text-sm font-medium text-gray-700 ring-1 ring-gray-200 hover:ring-gray-300">View in shop</a>
    </div>

    <div v-if="$page.props.flash.success" class="mb-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $page.props.flash.success }}</div>
    <div v-if="Object.keys(form.errors).length" class="mb-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">
      Please check the highlighted fields. <span v-for="(message, field) in form.errors" :key="field" class="block">{{ message }}</span>
    </div>

    <div class="grid xl:grid-cols-2 gap-6">
      <!-- Colours -->
      <section class="rounded-2xl bg-white p-6 ring-1 ring-gray-900/5">
        <div class="flex items-center justify-between mb-4">
          <div>
            <h2 class="font-semibold">Colours</h2>
            <p class="text-sm text-gray-500">Each colour gets its own photo on the product page.</p>
          </div>
          <button type="button" class="rounded-xl bg-gray-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-black" @click="addColour">Add colour</button>
        </div>
        <p v-if="!form.colours.length" class="rounded-xl bg-gray-50 px-4 py-6 text-center text-sm text-gray-500">No colours. Add one if this product comes in more than one colour.</p>
        <ul class="space-y-3">
          <li v-for="(colour, index) in form.colours" :key="colour.key" class="flex items-center gap-4 rounded-xl ring-1 ring-gray-200 p-3">
            <label class="relative h-16 w-16 flex-none cursor-pointer overflow-hidden rounded-xl bg-gray-100 ring-1 ring-gray-200" :title="colour.preview ? 'Replace photo' : 'Add photo'">
              <img v-if="colour.preview" :src="colour.preview" alt="" class="h-full w-full object-cover object-top" />
              <span v-else class="flex h-full w-full items-center justify-center text-[10px] text-gray-400">Add photo</span>
              <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="pickPhoto(colour, $event)" />
            </label>
            <div class="flex-1 min-w-0">
              <input v-model="colour.name" type="text" placeholder="Colour name, e.g. Lilac" class="w-full rounded-xl border-gray-200 text-sm focus:border-gray-900 focus:ring-gray-900" />
              <p v-if="form.errors[`colours.${index}.name`]" class="mt-1 text-xs text-red-600">Give this colour a name.</p>
              <p v-if="form.errors[`colours.${index}.file`]" class="mt-1 text-xs text-red-600">{{ form.errors[`colours.${index}.file`] }}</p>
            </div>
            <button v-if="colour.preview" type="button" class="text-xs text-gray-500 hover:text-gray-900" @click="clearPhoto(colour)">Remove photo</button>
            <button type="button" class="text-xs text-red-600 hover:text-red-700" @click="removeColour(index)">Remove</button>
          </li>
        </ul>
      </section>

      <!-- Sizes -->
      <section class="rounded-2xl bg-white p-6 ring-1 ring-gray-900/5">
        <h2 class="font-semibold">Sizes</h2>
        <p class="text-sm text-gray-500 mb-4">Shoppers must pick one before adding to the bag.</p>
        <div class="flex gap-2">
          <input v-model="sizeInput" type="text" placeholder="Add a size, e.g. M" class="flex-1 rounded-xl border-gray-200 text-sm focus:border-gray-900 focus:ring-gray-900" @keydown.enter.prevent="addSize()" />
          <button type="button" class="rounded-xl bg-gray-900 px-3.5 py-2 text-sm font-medium text-white hover:bg-black" @click="addSize()">Add</button>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
          <span class="text-xs text-gray-400 self-center">Quick add:</span>
          <button v-for="preset in presets" :key="preset" type="button" class="rounded-full px-3 py-1 text-xs ring-1 ring-gray-200 hover:ring-gray-400 disabled:opacity-30" :disabled="form.sizes.includes(preset)" @click="addSize(preset)">{{ preset }}</button>
        </div>
        <div class="mt-5 flex flex-wrap gap-2">
          <span v-for="size in form.sizes" :key="size" class="inline-flex items-center gap-2 rounded-full bg-gray-900 px-3 py-1.5 text-sm text-white">
            {{ size }}
            <button type="button" class="text-white/60 hover:text-white" :aria-label="`Remove size ${size}`" @click="removeSize(size)">×</button>
          </span>
          <p v-if="!form.sizes.length" class="text-sm text-gray-500">No sizes.</p>
        </div>
      </section>
    </div>

    <!-- Stock grid -->
    <section class="mt-6 rounded-2xl bg-white p-6 ring-1 ring-gray-900/5">
      <h2 class="font-semibold">Stock</h2>
      <p class="text-sm text-gray-500 mb-4">How many of each combination you have. 0 shows as sold out.</p>
      <p v-if="!hasVariations" class="rounded-xl bg-gray-50 px-4 py-6 text-center text-sm text-gray-500">This product has no colours or sizes, so its stock is set on the product itself.</p>
      <div v-else class="overflow-x-auto">
        <table class="min-w-full text-sm">
          <thead>
            <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
              <th class="py-2 pr-4 font-medium">Colour</th>
              <th v-for="size in columns" :key="size" class="py-2 px-2 font-medium text-center">{{ size || "Stock" }}</th>
              <th class="py-2 pl-4 font-medium text-right">Total</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-for="row in rows" :key="row.key">
              <td class="py-2 pr-4">
                <div class="flex items-center gap-3">
                  <img v-if="row.preview" :src="row.preview" alt="" class="h-9 w-9 rounded-lg object-cover object-top" />
                  <span class="font-medium">{{ row.label }}</span>
                </div>
              </td>
              <td v-for="size in columns" :key="size" class="py-2 px-2 text-center">
                <input v-model.number="form.stock[stockKey(row.key, size)]" type="number" min="0" placeholder="0" class="w-20 rounded-lg border-gray-200 text-center text-sm focus:border-gray-900 focus:ring-gray-900" />
              </td>
              <td class="py-2 pl-4 text-right font-medium">{{ rowTotal(row.key) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <div class="mt-6 flex justify-end">
      <button type="button" class="rounded-xl bg-gray-900 px-6 py-3 text-sm font-medium text-white hover:bg-black disabled:opacity-50" :disabled="form.processing" @click="save">
        {{ form.processing ? "Saving…" : "Save colours & sizes" }}
      </button>
    </div>
  </AdminLayout>
</template>
