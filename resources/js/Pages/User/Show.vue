<script setup>
import UserLayout from "./Layouts/UserLayout.vue";
import { Head, Link } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import { formatMoney } from "@/Components/Couture/money";
import { useAddToCart } from "@/Components/Couture/useAddToCart";

const props = defineProps({
    product: Object, // includes colours [{id, name, image}] and variants [{id, product_colour_id, size, quantity}]
    initialColour: { type: String, default: null }, // ?colour=lilac
});

const addToCart = useAddToCart();
const slug = (text) => text.toLowerCase().trim().replace(/[^a-z0-9]+/g, "-").replace(/(^-|-$)/g, "");

// ---- Variations ----
const colours = computed(() => props.product.colours ?? []);
const variants = computed(() => props.product.variants ?? []);
const hasVariations = computed(() => variants.value.length > 0);
const sizes = computed(() => [...new Set([...variants.value].sort((a, b) => a.id - b.id).map((v) => v.size).filter(Boolean))]);

const stockFor = (colourId, size = null) =>
    variants.value
        .filter((v) => (colourId === null || v.product_colour_id === colourId) && (size === null || v.size === size))
        .reduce((sum, v) => sum + Number(v.quantity), 0);

const startColour =
    colours.value.find((c) => props.initialColour && slug(c.name) === props.initialColour) ??
    colours.value.find((c) => stockFor(c.id) > 0) ??
    colours.value[0];
const selectedColourId = ref(startColour?.id ?? null);
const selectedSize = ref(sizes.value.length === 1 ? sizes.value[0] : null);
const sizeError = ref(false);

const selectedColour = computed(() => colours.value.find((c) => c.id === selectedColourId.value));
const selectedVariant = computed(() => {
    if (!hasVariations.value) return null;
    if (sizes.value.length && !selectedSize.value) return null;
    return variants.value.find(
        (v) => (v.product_colour_id ?? null) === (selectedColourId.value ?? null) && (v.size ?? null) === (selectedSize.value ?? null)
    ) ?? null;
});

const available = computed(() => {
    if (!hasVariations.value) return Number(props.product.quantity);
    if (selectedVariant.value) return Number(selectedVariant.value.quantity);
    return stockFor(selectedColourId.value);
});
const inStock = computed(() => available.value > 0);

const chooseColour = (colour) => {
    selectedColourId.value = colour.id;
    // Keep the address shareable: ?colour=lilac
    const url = new URL(window.location.href);
    url.searchParams.set("colour", slug(colour.name));
    window.history.replaceState(window.history.state, "", url);
};

const add = () => {
    if (hasVariations.value && !selectedVariant.value) {
        sizeError.value = true;
        return;
    }
    addToCart(props.product, selectedVariant.value ? { variant_id: selectedVariant.value.id } : {});
};
watch(selectedSize, () => (sizeError.value = false));

// ---- Gallery: the selected colour's photo leads, then the product's own photos ----
const images = computed(() => {
    const list = props.product.product_images.map((image) => image.image);
    const colourImage = selectedColour.value?.image;
    return colourImage ? [colourImage, ...list.filter((image) => image !== colourImage)] : list;
});
const selectedIndex = ref(0);
watch(selectedColourId, () => (selectedIndex.value = 0));
const selectedImage = computed(() => images.value[selectedIndex.value] ?? images.value[0]);
</script>

<template>
    <Head :title="product.title" />
    <UserLayout bare>
        <section class="container-site pt-32 sm:pt-40 grid lg:grid-cols-[1.1fr_1fr] gap-10 lg:gap-20 items-start">
            <!-- Gallery -->
            <div class="lg:sticky lg:top-28 space-y-4">
                <div class="relative aspect-[4/5] overflow-hidden rounded-[28px] bg-panel">
                    <img
                        v-if="selectedImage"
                        :key="selectedImage"
                        :src="`/${selectedImage}`"
                        :alt="`${product.title}${selectedColour ? ' in ' + selectedColour.name : ''}`"
                        class="h-full w-full object-cover animate-[fadeIn_0.3s_ease-out]"
                    />
                    <img v-else src="/product_images/No_Image_Available.jpg" :alt="product.title" class="h-full w-full object-cover" />
                    <span v-if="images.length > 1" class="absolute bottom-4 right-4 rounded-full bg-white/90 px-3 py-1.5 text-xs tracking-[0.15em]">
                        {{ String(selectedIndex + 1).padStart(2, '0') }} / {{ String(images.length).padStart(2, '0') }}
                    </span>
                </div>

                <div v-if="images.length > 1" class="flex gap-3 overflow-x-auto pb-1">
                    <button
                        v-for="(image, index) in images"
                        :key="image"
                        type="button"
                        data-cursor=""
                        @click="selectedIndex = index"
                        :aria-label="`Show image ${index + 1} of ${images.length}`"
                        :aria-pressed="selectedIndex === index"
                        class="h-24 w-20 flex-none overflow-hidden rounded-2xl bg-panel transition focus:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2"
                        :class="selectedIndex === index ? 'ring-2 ring-ink ring-offset-2 ring-offset-paper' : 'opacity-60 hover:opacity-100'"
                    >
                        <img :src="`/${image}`" :alt="`${product.title} - Image ${index + 1}`" class="h-full w-full object-cover" />
                    </button>
                </div>
            </div>

            <!-- Details -->
            <div class="lg:pt-6" data-reveal>
                <nav class="flex items-center gap-2 text-xs tracking-[0.15em] uppercase text-smoke mb-10" aria-label="Breadcrumb">
                    <Link :href="route('products.index')" class="hover:text-ink">Shop</Link>
                    <span>/</span>
                    <Link v-if="product.collection" :href="route('collections.show', product.collection.slug)" class="hover:text-ink">{{ product.collection.name }}</Link>
                </nav>

                <h1 class="font-display font-extrabold uppercase tracking-tighter leading-[0.92] text-[clamp(2.4rem,5vw,4.6rem)]">{{ product.title }}</h1>
                <p class="mt-6 font-serif italic text-4xl">{{ formatMoney(product.price) }}</p>
                <p class="mt-3 flex items-center gap-2 text-sm text-gray-600">
                    <span class="h-2 w-2 rounded-full" :class="inStock ? 'bg-emerald-500' : 'bg-gray-400'"></span>
                    <template v-if="inStock">In stock · {{ available }} available</template>
                    <template v-else>Sold out{{ selectedVariant || selectedColour ? ' in this option' : '' }}</template>
                </p>

                <!-- Colour -->
                <div v-if="colours.length" class="mt-10">
                    <p class="text-xs tracking-[0.15em] uppercase text-smoke">
                        Colour <span class="ml-2 normal-case tracking-normal text-sm text-ink">{{ selectedColour?.name }}</span>
                    </p>
                    <div class="mt-4 flex flex-wrap gap-3" role="radiogroup" aria-label="Colour">
                        <button
                            v-for="colour in colours"
                            :key="colour.id"
                            type="button"
                            role="radio"
                            data-cursor=""
                            :aria-checked="colour.id === selectedColourId"
                            :aria-label="`${colour.name}${stockFor(colour.id) > 0 ? '' : ', sold out'}`"
                            :title="stockFor(colour.id) > 0 ? colour.name : `${colour.name} (sold out)`"
                            class="relative h-16 w-16 overflow-hidden rounded-full bg-panel transition focus:outline-none focus-visible:ring-2 focus-visible:ring-ink focus-visible:ring-offset-2"
                            :class="[
                                colour.id === selectedColourId ? 'ring-2 ring-ink ring-offset-2 ring-offset-paper' : 'hover:scale-105',
                                stockFor(colour.id) > 0 ? '' : 'opacity-40',
                            ]"
                            @click="chooseColour(colour)"
                        >
                            <img v-if="colour.image" :src="`/${colour.image}`" alt="" class="h-full w-full object-cover object-top scale-[1.6] origin-top" />
                            <span v-else class="flex h-full w-full items-center justify-center text-[10px] uppercase">{{ colour.name.slice(0, 2) }}</span>
                        </button>
                    </div>
                </div>

                <!-- Size -->
                <div v-if="sizes.length" class="mt-8">
                    <p class="text-xs tracking-[0.15em] uppercase" :class="sizeError ? 'text-red-600' : 'text-smoke'">
                        {{ sizeError ? 'Please choose a size' : 'Size' }}
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2" role="radiogroup" aria-label="Size">
                        <button
                            v-for="size in sizes"
                            :key="size"
                            type="button"
                            role="radio"
                            data-cursor=""
                            :aria-checked="selectedSize === size"
                            :disabled="stockFor(selectedColourId, size) === 0"
                            :aria-label="`${size}${stockFor(selectedColourId, size) === 0 ? ', sold out' : ''}`"
                            class="min-w-[3.5rem] rounded-full px-4 py-2.5 text-sm transition disabled:cursor-not-allowed disabled:line-through disabled:opacity-35"
                            :class="selectedSize === size ? 'bg-ink text-paper' : 'ring-1 ring-black/20 hover:ring-ink'"
                            @click="selectedSize = size"
                        >
                            {{ size }}
                        </button>
                    </div>
                </div>

                <p class="mt-10 text-lg font-light leading-relaxed text-gray-700 max-w-xl">
                    {{ product.description || 'Handcrafted by Bold Couture in Maseru.' }}
                </p>

                <div class="mt-10 grid sm:grid-cols-2 gap-3 max-w-xl">
                    <button type="button" class="pill-btn" :disabled="!inStock" data-magnetic @click="add">
                        {{ inStock ? 'Add to bag' : 'Sold out' }}
                    </button>
                    <Link :href="route('cart.view')" class="pill-btn pill-btn--ghost">View bag</Link>
                </div>

                <dl class="mt-14 border-t border-black/15 max-w-xl text-sm">
                    <div v-if="product.collection" class="flex justify-between gap-6 border-b border-black/15 py-4">
                        <dt class="tracking-[0.15em] uppercase text-smoke text-xs">Collection</dt>
                        <dd>{{ product.collection.name }}</dd>
                    </div>
                    <div class="flex justify-between gap-6 border-b border-black/15 py-4">
                        <dt class="tracking-[0.15em] uppercase text-smoke text-xs">Made</dt>
                        <dd>By hand in Maseru, Lesotho</dd>
                    </div>
                    <div class="flex justify-between gap-6 border-b border-black/15 py-4">
                        <dt class="tracking-[0.15em] uppercase text-smoke text-xs">Questions</dt>
                        <dd><Link :href="route('contact')" class="underline underline-offset-4 hover:text-smoke">Get in touch</Link></dd>
                    </div>
                </dl>
            </div>
        </section>
    </UserLayout>
</template>
